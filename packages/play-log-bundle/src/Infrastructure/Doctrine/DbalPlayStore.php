<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\RetryableException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Query\QueryBuilder;
use Doctrine\DBAL\Types\Types;
use Override;
use Tilttek\PlayLog\Contract\PlayStore;
use Tilttek\PlayLog\Exception\InvalidPlay;
use Tilttek\PlayLog\Exception\PlayConflict;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\PlayQuery;
use Tilttek\PlayLog\PlayQueryKind;
use Tilttek\PlayLog\Seat;
use Tilttek\PlayLogBundle\Application\Contract\PlayCatalog;
use Tilttek\PlayLogBundle\Domain\Model\PlayRecord;
use Tilttek\PlayLogBundle\Domain\Model\RefusalRecord;
use Tilttek\PlayLogBundle\Domain\Model\SeatRecord;

/**
 * The plays, their seats and the refusals, through a DBAL connection.
 *
 * A change compares the version in the `UPDATE` itself, and writes the seats and the refusals again in the same
 * transaction. A writer that finds another version, an identifier taken, a deadlock or a lock held too long writes
 * nothing and throws `PlayConflict`. A play is read with its seats and its refusals in one statement, so that the member
 * who has just declined a seat is never read as holding it. The store keeps nothing between two calls.
 */
final readonly class DbalPlayStore implements PlayCatalog, PlayStore
{
    /** How many plays one statement reads with their seats. */
    private const int BATCH = 200;

    private const string PLAY = 'p.seq, p.id, p.game, p.recorded_by, p.result, p.played_at, p.minutes, p.play_group, p.place, p.version';

    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function play(string $id): ?Play
    {
        return array_first($this->read('p.id = ?', $id, Types::STRING));
    }

    #[Override]
    public function save(Play $play): Play
    {
        try {
            Atomic::run($this->connection, function () use ($play): void {
                $values = [
                    'game' => $play->game,
                    'recorded_by' => $play->recordedBy,
                    'result' => $play->result->value,
                    'played_at' => Rows::utc($play->playedAt),
                    'minutes' => $play->minutes,
                    'play_group' => $play->group,
                    'place' => $play->place,
                    'version' => $play->version + 1,
                ];
                $types = ['played_at' => Types::DATETIME_IMMUTABLE];

                if (0 === $play->version) {
                    $this->connection->insert(PlayRecord::TABLE, ['id' => $play->id] + $values, $types);
                } elseif (1 !== $this->connection->update(PlayRecord::TABLE, $values, ['id' => $play->id, 'version' => $play->version], $types)) {
                    throw PlayConflict::changed($play->id);
                }

                $this->writeSeats($this->sequence($play->id) ?? throw PlayConflict::changed($play->id), $play);
            });
        } catch (UniqueConstraintViolationException|ForeignKeyConstraintViolationException|RetryableException) {
            throw PlayConflict::changed($play->id);
        }

        return $play->withVersion($play->version + 1);
    }

    #[Override]
    public function delete(Play $play): void
    {
        try {
            Atomic::run($this->connection, function () use ($play): void {
                $sequence = $this->sequence($play->id);

                // The rows that name the play go first: SQLite ignores the foreign keys unless told otherwise.
                if (null !== $sequence) {
                    $this->clear($sequence);
                }

                if (1 !== $this->connection->delete(PlayRecord::TABLE, ['id' => $play->id, 'version' => $play->version])) {
                    throw PlayConflict::changed($play->id);
                }
            });
        } catch (ForeignKeyConstraintViolationException|RetryableException) {
            throw PlayConflict::changed($play->id);
        }
    }

    /**
     * The order is settled at once, and the plays are read by batches as they are asked for: one deleted meanwhile is left
     * out.
     */
    #[Override]
    public function plays(PlayQuery $query, int $limit): iterable
    {
        return $this->inBatches($this->sequences($query, 0, $limit));
    }

    #[Override]
    public function page(PlayQuery $query, int $offset, int $limit): array
    {
        return [...$this->inBatches($this->sequences($query, $offset, $limit))];
    }

    #[Override]
    public function count(PlayQuery $query): int
    {
        return Rows::integer($this->matching($query)->select('COUNT(*)')->executeQuery()->fetchOne());
    }

    /**
     * @return list<int>
     */
    private function sequences(PlayQuery $query, int $offset, int $limit): array
    {
        if ($limit < 1 || $offset < 0) {
            throw InvalidPlay::because('A store reads at least one play at once, from the first.');
        }

        return array_map(Rows::integer(...), $this->matching($query)
            ->select('p.seq')
            ->orderBy('CASE WHEN p.played_at IS NULL THEN 1 ELSE 0 END')
            ->addOrderBy('p.played_at', 'DESC')
            ->addOrderBy('p.id')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->executeQuery()
            ->fetchFirstColumn());
    }

    private function matching(PlayQuery $query): QueryBuilder
    {
        $builder = $this->connection->createQueryBuilder()->from(PlayRecord::TABLE, 'p')->setParameter('subject', $query->subject);

        match ($query->kind) {
            PlayQueryKind::Member, PlayQueryKind::Pending => $builder
                ->where('p.seq IN (SELECT s.play FROM '.SeatRecord::TABLE.' s WHERE s.member = :subject AND s.confirmed = :confirmed)')
                ->setParameter('confirmed', PlayQueryKind::Member === $query->kind, Types::BOOLEAN),
            PlayQueryKind::Declined => $builder->where('p.seq IN (SELECT r.play FROM '.RefusalRecord::TABLE.' r WHERE r.member = :subject)'),
            PlayQueryKind::RecordedBy => $builder->where('p.recorded_by = :subject'),
            PlayQueryKind::Group => $builder->where('p.play_group = :subject'),
        };

        if (null !== $query->game) {
            $builder->andWhere('p.game = :game')->setParameter('game', $query->game);
        }

        if ($query->from instanceof DateTimeImmutable) {
            $builder->andWhere('p.played_at >= :from')->setParameter('from', Rows::utc($query->from), Types::DATETIME_IMMUTABLE);
        }

        if ($query->until instanceof DateTimeImmutable) {
            $builder->andWhere('p.played_at < :until')->setParameter('until', Rows::utc($query->until), Types::DATETIME_IMMUTABLE);
        }

        return $builder;
    }

    /**
     * @param list<int> $sequences
     *
     * @return iterable<int, Play>
     */
    private function inBatches(array $sequences): iterable
    {
        foreach (array_chunk($sequences, self::BATCH) as $batch) {
            $plays = $this->read('p.seq IN (?)', $batch, ArrayParameterType::INTEGER);

            foreach ($batch as $sequence) {
                if (isset($plays[$sequence])) {
                    yield $plays[$sequence];
                }
            }
        }
    }

    /**
     * @param literal-string   $where
     * @param string|list<int> $value
     *
     * @return array<int, Play> by sequence
     */
    private function read(string $where, string|array $value, string|ArrayParameterType $type): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT '.self::PLAY.', s.position, s.member, s.score, s.winner, s.confirmed, 0 AS refusal FROM '.PlayRecord::TABLE.' p INNER JOIN '.SeatRecord::TABLE.' s ON s.play = p.seq WHERE '.$where
            .' UNION ALL SELECT '.self::PLAY.', NULL, r.member, NULL, NULL, NULL, 1 FROM '.PlayRecord::TABLE.' p INNER JOIN '.RefusalRecord::TABLE.' r ON r.play = p.seq WHERE '.$where,
            [$value, $value],
            [$type, $type],
        );
        $heads = [];
        $seats = [];
        $refusals = [];

        foreach ($rows as $row) {
            $sequence = Rows::integer($row['seq']);
            $heads[$sequence] = $row;

            if (1 === Rows::integer($row['refusal'])) {
                $refusals[$sequence][] = Rows::text($row['member']);
            } else {
                $seats[$sequence][Rows::integer($row['position'])] = new Seat(Rows::nullableText($row['member']), Rows::nullableInteger($row['score']), Rows::boolean($row['winner']), Rows::boolean($row['confirmed']));
            }
        }

        $plays = [];

        foreach ($heads as $sequence => $row) {
            $seated = $seats[$sequence] ?? [];
            ksort($seated);
            $plays[$sequence] = $this->hydrate($row, array_values($seated), $refusals[$sequence] ?? []);
        }

        return $plays;
    }

    /**
     * @param array<string, mixed> $row
     * @param list<Seat>           $seats
     * @param list<string>         $refusals
     */
    private function hydrate(array $row, array $seats, array $refusals): Play
    {
        // The library compares the refusals as a list: the same rows give the same one on every platform.
        sort($refusals, \SORT_STRING);

        return new Play(
            Rows::text($row['id']),
            Rows::text($row['game']),
            Rows::text($row['recorded_by']),
            $seats,
            Rows::result($row['result']),
            Rows::moment($row['played_at'], $this->connection->getDatabasePlatform()),
            Rows::nullableInteger($row['minutes']),
            Rows::nullableText($row['play_group']),
            Rows::nullableText($row['place']),
            Rows::integer($row['version']),
            $refusals,
        );
    }

    private function writeSeats(int $sequence, Play $play): void
    {
        $this->clear($sequence);

        foreach ($play->seats as $position => $seat) {
            $this->connection->insert(SeatRecord::TABLE, [
                'play' => $sequence,
                'position' => $position,
                'member' => $seat->member,
                'score' => $seat->score,
                'winner' => $seat->winner,
                'confirmed' => $seat->confirmed,
            ], ['winner' => Types::BOOLEAN, 'confirmed' => Types::BOOLEAN]);
        }

        foreach ($play->declined as $member) {
            $this->connection->insert(RefusalRecord::TABLE, ['play' => $sequence, 'member' => $member]);
        }
    }

    private function clear(int $sequence): void
    {
        $this->connection->delete(SeatRecord::TABLE, ['play' => $sequence]);
        $this->connection->delete(RefusalRecord::TABLE, ['play' => $sequence]);
    }

    private function sequence(string $id): ?int
    {
        $sequence = $this->connection->fetchOne('SELECT seq FROM '.PlayRecord::TABLE.' WHERE id = ?', [$id]);

        return false === $sequence ? null : Rows::integer($sequence);
    }
}
