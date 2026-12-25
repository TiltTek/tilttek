<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine;

use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\RetryableException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Query\QueryBuilder;
use Doctrine\DBAL\Types\Types;
use Override;
use Tilttek\SessionScheduler\Contract\SessionStore;
use Tilttek\SessionScheduler\Exception\InvalidSchedule;
use Tilttek\SessionScheduler\Exception\ScheduleConflict;
use Tilttek\SessionScheduler\ReminderCursor;
use Tilttek\SessionScheduler\Reply;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionScheduler\SessionQuery;
use Tilttek\SessionScheduler\SessionStatus;
use Tilttek\SessionSchedulerBundle\Application\Contract\ScheduleCatalog;
use Tilttek\SessionSchedulerBundle\Domain\Model\PlayerRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\ReplyRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\SeriesRecord;
use Tilttek\SessionSchedulerBundle\Domain\Model\SessionRecord;

/**
 * The series, their players, their sessions and the replies, through a DBAL connection.
 *
 * A change compares the version in the `UPDATE` itself, then writes what differs in the same transaction. A writer that
 * finds another version, an identifier taken, a deadlock or a lock held too long writes nothing and throws
 * `ScheduleConflict`. In a transaction that a deadlock undid, the exception of Doctrine goes through: trying again there
 * would write outside any transaction.
 *
 * A series is read with its players, and a session with its replies, in one statement: neither is a mix of two versions.
 * The store keeps nothing between two calls.
 */
final readonly class DbalSessionStore implements ScheduleCatalog, SessionStore
{
    /** A session `x` of a series `s` the member plays in or runs. */
    private const string TAKES_PART = '(x.game_master = :member OR (x.game_master IS NULL AND s.game_master = :member) OR s.seq IN (SELECT p.series FROM '.PlayerRecord::TABLE.' p WHERE p.member = :member))';

    /** A series `s` the member runs or plays in. */
    private const string SEATS = '(s.game_master = :member OR s.seq IN (SELECT p.series FROM '.PlayerRecord::TABLE.' p WHERE p.member = :member))';

    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function series(string $id): ?Series
    {
        $sequence = $this->sequence(SeriesRecord::TABLE, $id);

        return null === $sequence ? null : $this->readSeries([$sequence])[0] ?? null;
    }

    #[Override]
    public function saveSeries(Series $series, array $sessions = []): Series
    {
        $values = [
            'campaign' => $series->campaign,
            'game_master' => $series->gameMaster,
            'starts_at' => Rows::kept($series->start),
            'time_zone' => $series->start->getTimezone()->getName(),
            'recurrence' => (string) $series->rule,
            'minutes' => $series->minutes,
            'quorum' => $series->quorum,
            'notice' => $series->notice,
            'reminder' => $series->reminder,
            'version' => $series->version + 1,
        ];

        $this->write('The series '.$series->id, function () use ($series, $values, $sessions): void {
            $sequence = $this->writeHead(SeriesRecord::TABLE, $series->id, $series->version, $values, ['starts_at' => Types::DATETIME_IMMUTABLE]);
            $this->writePlayers($sequence, $series->players);
            array_map($this->writeSession(...), $sessions);
        });

        return $series->withVersion($series->version + 1);
    }

    #[Override]
    public function session(string $id): ?Session
    {
        $sequence = $this->sequence(SessionRecord::TABLE, $id);

        return null === $sequence ? null : $this->readSessions([$sequence])[0] ?? null;
    }

    #[Override]
    public function save(Session $session): Session
    {
        return $this->saveAll([$session])[0];
    }

    #[Override]
    public function saveAll(array $sessions): array
    {
        $kept = [];
        $this->write('A session', function () use ($sessions, &$kept): void {
            $kept = array_map($this->writeSession(...), $sessions);
        });

        return $kept;
    }

    /**
     * @return list<Session>
     */
    #[Override]
    public function sessions(SessionQuery $query, int $limit): array
    {
        $builder = $this->sessionRows();

        if (null !== $query->series) {
            $builder->andWhere('s.id = :series')->setParameter('series', $query->series);
        }

        if ($query->status instanceof SessionStatus) {
            $builder->andWhere('x.status = :status')->setParameter('status', $query->status->value);
        }

        if ($query->from instanceof DateTimeImmutable) {
            $builder->andWhere('x.starts_at >= :from')->setParameter('from', Rows::second($query->from), Types::DATETIME_IMMUTABLE);
        }

        if ($query->through instanceof DateTimeImmutable) {
            $builder->andWhere('x.starts_at <= :through')->setParameter('through', Rows::utc($query->through), Types::DATETIME_IMMUTABLE);
        }

        if ($query->afterStart instanceof DateTimeImmutable && null !== $query->afterSession) {
            $this->goOn($builder, $query->afterStart, $query->afterSession);
        }

        return $this->pageOf($builder, 0, $limit);
    }

    /**
     * The delays the series set are read first, a hundred and sixty-eight at most: each gives a window of starts, which an
     * index finds on every database, where hours added to a column would not.
     *
     * @return list<Session>
     */
    #[Override]
    public function toRemind(DateTimeInterface $after, DateTimeInterface $through, int $limit, ?ReminderCursor $cursor = null): array
    {
        $delays = array_map(Rows::integer(...), $this->connection->fetchFirstColumn('SELECT DISTINCT s.reminder FROM '.SeriesRecord::TABLE.' s WHERE s.reminder IS NOT NULL ORDER BY s.reminder'));

        if ([] === $delays) {
            return $limit < 1 ? throw $this->unbounded() : [];
        }

        $builder = $this->sessionRows()->andWhere('x.status = :status')->setParameter('status', SessionStatus::Planned->value);
        $windows = [];

        foreach ($delays as $delay) {
            $hours = new DateInterval(\sprintf('PT%dH', $delay));
            $windows[] = $builder->expr()->and(
                's.reminder = '.$builder->createNamedParameter($delay, Types::INTEGER),
                'x.starts_at > '.$builder->createNamedParameter(Rows::utc($after)->add($hours), Types::DATETIME_IMMUTABLE),
                'x.starts_at <= '.$builder->createNamedParameter(Rows::utc($through)->add($hours), Types::DATETIME_IMMUTABLE),
            );
        }

        $builder->andWhere($builder->expr()->or(...$windows));

        if ($cursor instanceof ReminderCursor) {
            $this->goOn($builder, $cursor->startsAt, $cursor->session);
        }

        return $this->pageOf($builder, 0, $limit);
    }

    #[Override]
    public function countComing(string $member, DateTimeInterface $after): int
    {
        return Rows::integer($this->sessionRows()
            ->select('COUNT(*)')
            ->innerJoin('x', ReplyRecord::TABLE, 'r', 'r.session = x.seq AND r.member = :member AND r.reply = :coming')
            ->andWhere('x.status = :status')
            ->andWhere('x.starts_at > :after')
            ->andWhere(self::TAKES_PART)
            ->setParameter('member', $member)
            ->setParameter('coming', Reply::Coming->value)
            ->setParameter('status', SessionStatus::Planned->value)
            ->setParameter('after', Rows::utc($after), Types::DATETIME_IMMUTABLE)
            ->executeQuery()
            ->fetchOne());
    }

    #[Override]
    public function seriesOf(string $member, int $offset, int $limit): array
    {
        $this->check($offset, $limit);

        return $this->readSeries(array_map(Rows::integer(...), $this->seriesRows($member)
            ->select('s.seq')
            ->orderBy('s.seq', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->executeQuery()
            ->fetchFirstColumn()));
    }

    #[Override]
    public function countSeriesOf(string $member): int
    {
        return Rows::integer($this->seriesRows($member)->select('COUNT(*)')->executeQuery()->fetchOne());
    }

    #[Override]
    public function seriesNamed(array $ids): array
    {
        $sequences = [] === $ids ? [] : $this->connection->fetchFirstColumn('SELECT seq FROM '.SeriesRecord::TABLE.' WHERE id IN (?)', [$ids], [ArrayParameterType::STRING]);

        return array_column($this->readSeries(array_map(Rows::integer(...), $sequences)), null, 'id');
    }

    #[Override]
    public function sessionsOf(string $member, DateTimeImmutable $from, ?DateTimeImmutable $through, int $offset, int $limit): array
    {
        return $this->pageOf($this->partsOf($member, $from, $through), $offset, $limit);
    }

    #[Override]
    public function countSessionsOf(string $member, DateTimeImmutable $from, ?DateTimeImmutable $through): int
    {
        return Rows::integer($this->partsOf($member, $from, $through)->select('COUNT(*)')->executeQuery()->fetchOne());
    }

    #[Override]
    public function recent(string $series, DateTimeImmutable $before, int $limit): array
    {
        $builder = $this->sessionRows()
            ->andWhere('s.id = :series')
            ->andWhere('x.starts_at < :before')
            ->setParameter('series', $series)
            ->setParameter('before', Rows::second($before), Types::DATETIME_IMMUTABLE);

        return $this->pageOf($builder, 0, $limit, 'DESC');
    }

    #[Override]
    public function sessionsNaming(string $member, int $offset, int $limit): array
    {
        $this->check($offset, $limit);

        return $this->readSessions(array_map(Rows::integer(...), $this->sessionRows()
            ->andWhere('(x.game_master = :member OR x.seq IN (SELECT r.session FROM '.ReplyRecord::TABLE.' r WHERE r.member = :member))')
            ->setParameter('member', $member)
            ->orderBy('x.seq')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->executeQuery()
            ->fetchFirstColumn()));
    }

    private function sessionRows(): QueryBuilder
    {
        return $this->connection->createQueryBuilder()
            ->select('x.seq')
            ->from(SessionRecord::TABLE, 'x')
            ->innerJoin('x', SeriesRecord::TABLE, 's', 's.seq = x.series');
    }

    private function seriesRows(string $member): QueryBuilder
    {
        return $this->connection->createQueryBuilder()->from(SeriesRecord::TABLE, 's')->where(self::SEATS)->setParameter('member', $member);
    }

    private function partsOf(string $member, DateTimeImmutable $from, ?DateTimeImmutable $through): QueryBuilder
    {
        $builder = $this->sessionRows()
            ->andWhere('x.status = :status')
            ->andWhere('x.starts_at >= :from')
            ->andWhere(self::TAKES_PART)
            ->setParameter('status', SessionStatus::Planned->value)
            ->setParameter('from', Rows::second($from), Types::DATETIME_IMMUTABLE)
            ->setParameter('member', $member);

        if ($through instanceof DateTimeImmutable) {
            $builder->andWhere('x.starts_at <= :through')->setParameter('through', Rows::utc($through), Types::DATETIME_IMMUTABLE);
        }

        return $builder;
    }

    /**
     * Only the sessions after one, by start then by identifier.
     */
    private function goOn(QueryBuilder $builder, DateTimeImmutable $startsAt, string $session): void
    {
        $builder
            ->andWhere('(x.starts_at > :after_start OR (x.starts_at = :after_start AND x.id > :after_session))')
            ->setParameter('after_start', Rows::utc($startsAt), Types::DATETIME_IMMUTABLE)
            ->setParameter('after_session', $session);
    }

    /**
     * @param 'ASC'|'DESC' $order
     *
     * @return list<Session>
     */
    private function pageOf(QueryBuilder $builder, int $offset, int $limit, string $order = 'ASC'): array
    {
        $this->check($offset, $limit);

        return $this->readSessions(array_map(Rows::integer(...), $builder
            ->orderBy('x.starts_at', $order)
            ->addOrderBy('x.id', $order)
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->executeQuery()
            ->fetchFirstColumn()));
    }

    /**
     * @param list<int> $sequences
     *
     * @return list<Series> in the order of the sequences; one removed meanwhile is left out
     */
    private function readSeries(array $sequences): array
    {
        $heads = [];
        $players = [];

        foreach ($this->rows(
            'SELECT s.seq, s.id, s.campaign, s.game_master, s.starts_at, s.time_zone, s.recurrence, s.minutes, s.quorum, s.notice, s.reminder, s.version, p.member'
            .' FROM '.SeriesRecord::TABLE.' s LEFT JOIN '.PlayerRecord::TABLE.' p ON p.series = s.seq WHERE s.seq IN (?) ORDER BY s.seq, p.position',
            $sequences,
        ) as $row) {
            $sequence = Rows::integer($row['seq']);
            $heads[$sequence] = $row;

            if (null !== $row['member']) {
                $players[$sequence][] = Rows::text($row['member']);
            }
        }

        $platform = $this->connection->getDatabasePlatform();
        $read = [];

        foreach ($sequences as $sequence) {
            $head = $heads[$sequence] ?? null;

            if (null !== $head) {
                $read[] = new Series(
                    Rows::text($head['id']),
                    Rows::text($head['campaign']),
                    Rows::text($head['game_master']),
                    Rows::moment($head['starts_at'], $platform, $head['time_zone']),
                    Rows::rule($head['recurrence']),
                    $players[$sequence] ?? [],
                    Rows::integer($head['minutes']),
                    Rows::integer($head['quorum']),
                    Rows::integer($head['notice']),
                    null === $head['reminder'] ? null : Rows::integer($head['reminder']),
                    Rows::integer($head['version']),
                );
            }
        }

        return $read;
    }

    /**
     * @param list<int> $sequences
     *
     * @return list<Session> in the order of the sequences; one removed meanwhile is left out
     */
    private function readSessions(array $sequences): array
    {
        $heads = [];
        $replies = [];

        foreach ($this->rows(
            'SELECT x.seq, x.id, s.id AS series, x.starts_at, x.time_zone, x.minutes, x.occurrence, x.off_calendar, x.status, x.game_master, x.version, r.member, r.reply'
            .' FROM '.SessionRecord::TABLE.' x INNER JOIN '.SeriesRecord::TABLE.' s ON s.seq = x.series LEFT JOIN '.ReplyRecord::TABLE.' r ON r.session = x.seq WHERE x.seq IN (?) ORDER BY x.seq, r.member',
            $sequences,
        ) as $row) {
            $sequence = Rows::integer($row['seq']);
            $heads[$sequence] = $row;

            if (null !== $row['member']) {
                $replies[$sequence][Rows::text($row['member'])] = Rows::reply($row['reply']);
            }
        }

        $platform = $this->connection->getDatabasePlatform();
        $read = [];

        foreach ($sequences as $sequence) {
            $head = $heads[$sequence] ?? null;

            if (null !== $head) {
                $read[] = new Session(
                    Rows::text($head['id']),
                    Rows::text($head['series']),
                    Rows::moment($head['starts_at'], $platform, $head['time_zone']),
                    Rows::integer($head['minutes']),
                    null === $head['occurrence'] ? null : Rows::moment($head['occurrence'], $platform, $head['time_zone']),
                    Rows::boolean($head['off_calendar']),
                    Rows::status($head['status']),
                    Rows::nullableText($head['game_master']),
                    $replies[$sequence] ?? [],
                    Rows::integer($head['version']),
                );
            }
        }

        return $read;
    }

    /**
     * @param literal-string $sql
     * @param list<int>      $sequences
     *
     * @return list<array<string, mixed>>
     */
    private function rows(string $sql, array $sequences): array
    {
        return [] === $sequences ? [] : $this->connection->fetchAllAssociative($sql, [$sequences], [ArrayParameterType::INTEGER]);
    }

    /**
     * @param callable(): void $work
     */
    private function write(string $what, callable $work): void
    {
        try {
            Atomic::run($this->connection, $work);
        } catch (UniqueConstraintViolationException|ForeignKeyConstraintViolationException|RetryableException $failure) {
            throw $this->connection->isTransactionActive() && $this->connection->isRollbackOnly() ? $failure : ScheduleConflict::changed($what);
        }
    }

    private function writeSession(Session $session): Session
    {
        $values = [
            // A series gone meanwhile leaves no session behind.
            'series' => $this->sequence(SeriesRecord::TABLE, $session->series) ?? throw ScheduleConflict::changed('The series '.$session->series),
            'starts_at' => Rows::kept($session->startsAt),
            'time_zone' => $session->startsAt->getTimezone()->getName(),
            'minutes' => $session->minutes,
            'occurrence' => $session->occurrence instanceof DateTimeImmutable ? Rows::kept($session->occurrence) : null,
            'off_calendar' => $session->offCalendar,
            'status' => $session->status->value,
            'game_master' => $session->gameMaster,
            'version' => $session->version + 1,
        ];
        $types = ['starts_at' => Types::DATETIME_IMMUTABLE, 'occurrence' => Types::DATETIME_IMMUTABLE, 'off_calendar' => Types::BOOLEAN];
        $this->writeReplies($this->writeHead(SessionRecord::TABLE, $session->id, $session->version, $values, $types), $session->replies);

        return $session->withVersion($session->version + 1);
    }

    /**
     * Inserts a new row, or updates the one at the version given.
     *
     * @param literal-string               $table
     * @param array<literal-string, mixed> $values
     * @param array<string, string>        $types
     *
     * @return int its sequence
     */
    private function writeHead(string $table, string $id, int $version, array $values, array $types): int
    {
        if (0 === $version) {
            $this->connection->insert($table, ['id' => $id] + $values, $types);
        } elseif (1 !== $this->connection->update($table, $values, ['id' => $id, 'version' => $version], $types)) {
            throw ScheduleConflict::changed($id);
        }

        return $this->sequence($table, $id) ?? throw ScheduleConflict::changed($id);
    }

    /**
     * @param list<string> $players
     */
    private function writePlayers(int $sequence, array $players): void
    {
        $kept = array_map(Rows::text(...), $this->connection->fetchFirstColumn('SELECT member FROM '.PlayerRecord::TABLE.' WHERE series = ? ORDER BY position', [$sequence]));

        if ($kept === $players) {
            return;
        }

        $this->connection->delete(PlayerRecord::TABLE, ['series' => $sequence]);

        foreach ($players as $position => $member) {
            $this->connection->insert(PlayerRecord::TABLE, ['series' => $sequence, 'member' => $member, 'position' => $position]);
        }
    }

    /**
     * Writes the replies that differ only: a session changes by one at a time.
     *
     * @param array<string, Reply> $replies
     */
    private function writeReplies(int $sequence, array $replies): void
    {
        $kept = [];

        foreach ($this->rows('SELECT member, reply FROM '.ReplyRecord::TABLE.' WHERE session IN (?)', [$sequence]) as $row) {
            $kept[Rows::text($row['member'])] = Rows::reply($row['reply']);
        }

        foreach (array_keys(array_diff_key($kept, $replies)) as $member) {
            $this->connection->delete(ReplyRecord::TABLE, ['session' => $sequence, 'member' => $member]);
        }

        foreach ($replies as $member => $reply) {
            if (!isset($kept[$member])) {
                $this->connection->insert(ReplyRecord::TABLE, ['session' => $sequence, 'member' => $member, 'reply' => $reply->value]);
            } elseif ($kept[$member] !== $reply) {
                $this->connection->update(ReplyRecord::TABLE, ['reply' => $reply->value], ['session' => $sequence, 'member' => $member]);
            }
        }
    }

    /**
     * @param literal-string $table
     */
    private function sequence(string $table, string $id): ?int
    {
        $sequence = $this->connection->createQueryBuilder()->select('t.seq')->from($table, 't')->where('t.id = :id')->setParameter('id', $id)->executeQuery()->fetchOne();

        return false === $sequence ? null : Rows::integer($sequence);
    }

    private function check(int $offset, int $limit): void
    {
        if ($limit < 1 || $offset < 0) {
            throw $this->unbounded();
        }
    }

    private function unbounded(): InvalidSchedule
    {
        return InvalidSchedule::because('A store reads at least one row at once, from the first.');
    }
}
