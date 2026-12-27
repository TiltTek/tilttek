<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\RetryableException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Query\QueryBuilder;
use Doctrine\DBAL\Types\Types;
use Override;
use Tilttek\GameNight\Contract\NightStore;
use Tilttek\GameNight\Exception\InvalidNight;
use Tilttek\GameNight\Exception\NightConflict;
use Tilttek\GameNight\Exception\NightNotFound;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\NightStatus;
use Tilttek\GameNight\Registration;
use Tilttek\GameNight\Table;
use Tilttek\GameNightBundle\Application\Contract\NightCatalog;
use Tilttek\GameNightBundle\Application\NightQuery;
use Tilttek\GameNightBundle\Application\NightQueryKind;
use Tilttek\GameNightBundle\Domain\Model\CandidateRecord;
use Tilttek\GameNightBundle\Domain\Model\NightRecord;
use Tilttek\GameNightBundle\Domain\Model\RegistrationRecord;
use Tilttek\GameNightBundle\Domain\Model\TableRecord;

/**
 * The nights, their tables, their sign-ups and their votes, through a DBAL connection.
 *
 * A change compares the version in the `UPDATE` itself, then writes what differs in the same transaction. A writer that
 * finds another version, an identifier taken, a deadlock or a lock held too long writes nothing and throws
 * `NightConflict`. In a transaction of the application that a deadlock undid, the exception of Doctrine goes through:
 * trying again there would write outside any transaction.
 *
 * A night is read in several statements: its version is read again after the last one, and the reading starts over when it
 * moved, so that no night is a mix of two versions. The store keeps nothing between two calls.
 */
final readonly class DbalNightStore implements NightCatalog, NightStore
{
    /** How many times a night may change under its reading before the store gives up. */
    private const int READS = 5;

    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function night(string $id): GameNight
    {
        $sequence = $this->sequence($id) ?? throw NightNotFound::withId($id);

        return $this->read([$sequence])[$sequence] ?? throw NightNotFound::withId($id);
    }

    #[Override]
    public function save(GameNight $night): GameNight
    {
        try {
            Atomic::run($this->connection, function () use ($night): void {
                $values = [
                    'starts_at' => Rows::utc($night->startsAt),
                    'ends_at' => Rows::utc($night->endsAt),
                    'venue' => $night->venue,
                    'host' => $night->host,
                    'status' => $night->status->value,
                    'version' => $night->version + 1,
                ];
                $types = ['starts_at' => Types::DATETIME_IMMUTABLE, 'ends_at' => Types::DATETIME_IMMUTABLE];

                if (0 === $night->version) {
                    $this->connection->insert(NightRecord::TABLE, ['id' => $night->id] + $values, $types);
                } elseif (1 !== $this->connection->update(NightRecord::TABLE, $values, ['id' => $night->id, 'version' => $night->version], $types)) {
                    throw NightConflict::changed($night->id);
                }

                $sequence = $this->sequence($night->id) ?? throw NightConflict::changed($night->id);
                $this->writeTables($sequence, $night);
                $this->writeCandidates($sequence, $night);
                $this->writeRegistrations($sequence, $night);
            });
        } catch (UniqueConstraintViolationException|ForeignKeyConstraintViolationException|RetryableException $failure) {
            throw $this->isUndone() ? $failure : NightConflict::changed($night->id);
        }

        return $night->withVersion($night->version + 1);
    }

    #[Override]
    public function delete(GameNight $night): void
    {
        try {
            Atomic::run($this->connection, function () use ($night): void {
                $sequence = $this->sequence($night->id);

                // The rows that name the night go first: SQLite ignores the foreign keys unless told otherwise.
                if (null !== $sequence) {
                    foreach ([TableRecord::TABLE, CandidateRecord::TABLE, RegistrationRecord::TABLE] as $table) {
                        $this->connection->delete($table, ['night' => $sequence]);
                    }
                }

                if (1 !== $this->connection->delete(NightRecord::TABLE, ['id' => $night->id, 'version' => $night->version])) {
                    throw NightConflict::changed($night->id);
                }
            });
        } catch (ForeignKeyConstraintViolationException|RetryableException $failure) {
            throw $this->isUndone() ? $failure : NightConflict::changed($night->id);
        }
    }

    #[Override]
    public function page(NightQuery $query, int $offset, int $limit): array
    {
        if ($limit < 1 || $offset < 0) {
            throw InvalidNight::because('A store reads at least one night at once, from the first.');
        }

        $sequences = array_map(Rows::integer(...), $this->matching($query)
            ->select('n.seq')
            ->orderBy('n.starts_at', NightQueryKind::Upcoming === $query->kind ? 'ASC' : 'DESC')
            ->addOrderBy('n.id')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->executeQuery()
            ->fetchFirstColumn());
        $nights = $this->read($sequences);
        $page = [];

        foreach ($sequences as $sequence) {
            if (isset($nights[$sequence])) {
                $page[] = $nights[$sequence];
            }
        }

        return $page;
    }

    #[Override]
    public function count(NightQuery $query): int
    {
        return Rows::integer($this->matching($query)->select('COUNT(*)')->executeQuery()->fetchOne());
    }

    private function matching(NightQuery $query): QueryBuilder
    {
        $builder = $this->connection->createQueryBuilder()->from(NightRecord::TABLE, 'n');
        $signedUp = 'n.seq IN (SELECT r.night FROM '.RegistrationRecord::TABLE.' r WHERE r.member = :member)';

        match ($query->kind) {
            NightQueryKind::Upcoming => $builder->where('n.status = :status AND n.ends_at > :now')->setParameter('status', NightStatus::Published->value),
            NightQueryKind::SignedUp => $builder->where($signedUp),
            NightQueryKind::Hosted => $builder->where('n.host = :member'),
            NightQueryKind::Naming => $builder->where('n.host = :member OR '.$signedUp.' OR n.seq IN (SELECT t.night FROM '.TableRecord::TABLE.' t WHERE t.leader = :member)'),
            NightQueryKind::All => $builder,
        };

        if (null !== $query->member) {
            $builder->setParameter('member', $query->member);
        }

        if ($query->now instanceof DateTimeImmutable) {
            $builder->setParameter('now', Rows::utc($query->now), Types::DATETIME_IMMUTABLE);
        }

        return $builder;
    }

    /**
     * @param list<int> $sequences
     *
     * @return array<int, GameNight> by sequence; a night removed meanwhile is left out
     */
    private function read(array $sequences): array
    {
        if ([] === $sequences) {
            return [];
        }

        $heads = [];

        for ($read = 0; $read < self::READS; ++$read) {
            $heads = [];

            foreach ($this->rows('SELECT seq, id, starts_at, ends_at, venue, host, status, version FROM '.NightRecord::TABLE.' WHERE seq IN (?)', $sequences) as $row) {
                $heads[Rows::integer($row['seq'])] = $row;
            }

            $tables = $this->byNight('SELECT night, table_id, seats, game, leader FROM '.TableRecord::TABLE.' WHERE night IN (?) ORDER BY night, position', $sequences);
            $candidates = $this->byNight('SELECT night, game FROM '.CandidateRecord::TABLE.' WHERE night IN (?) ORDER BY night, position', $sequences);
            $registrations = $this->byNight('SELECT night, member, guest, status, table_id, vote FROM '.RegistrationRecord::TABLE.' WHERE night IN (?) ORDER BY night, position', $sequences);

            if ($this->isStill($heads, $sequences)) {
                $nights = [];

                foreach ($heads as $sequence => $head) {
                    $nights[$sequence] = $this->hydrate($head, $tables[$sequence] ?? [], $candidates[$sequence] ?? [], $registrations[$sequence] ?? []);
                }

                return $nights;
            }
        }

        throw NightConflict::changed(implode(', ', array_map(static fn (array $head): string => Rows::text($head['id']), $heads)));
    }

    /**
     * Whether the nights are all at the version of their heads.
     *
     * @param array<int, array<string, mixed>> $heads
     * @param list<int>                        $sequences
     */
    private function isStill(array $heads, array $sequences): bool
    {
        $rows = $this->rows('SELECT seq, version FROM '.NightRecord::TABLE.' WHERE seq IN (?)', $sequences);

        return \count($rows) === \count($heads) && array_all($rows, static function (array $row) use ($heads): bool {
            $head = $heads[Rows::integer($row['seq'])] ?? null;

            return null !== $head && Rows::integer($head['version']) === Rows::integer($row['version']);
        });
    }

    /**
     * @param literal-string $sql
     * @param list<int>      $sequences
     *
     * @return list<array<string, mixed>>
     */
    private function rows(string $sql, array $sequences): array
    {
        return $this->connection->fetchAllAssociative($sql, [$sequences], [ArrayParameterType::INTEGER]);
    }

    /**
     * @param literal-string $sql
     * @param list<int>      $sequences
     *
     * @return array<int, list<array<string, mixed>>>
     */
    private function byNight(string $sql, array $sequences): array
    {
        $rows = [];

        foreach ($this->rows($sql, $sequences) as $row) {
            $rows[Rows::integer($row['night'])][] = $row;
        }

        return $rows;
    }

    /**
     * @param array<string, mixed>       $head
     * @param list<array<string, mixed>> $tables
     * @param list<array<string, mixed>> $candidates
     * @param list<array<string, mixed>> $registrations
     */
    private function hydrate(array $head, array $tables, array $candidates, array $registrations): GameNight
    {
        $platform = $this->connection->getDatabasePlatform();
        $ballots = [];

        foreach ($registrations as $row) {
            if (null !== $row['vote']) {
                $ballots[Rows::text($row['member'])] = Rows::text($row['vote']);
            }
        }

        return new GameNight(
            Rows::text($head['id']),
            Rows::moment($head['starts_at'], $platform),
            Rows::moment($head['ends_at'], $platform),
            Rows::text($head['venue']),
            Rows::text($head['host']),
            array_map(static fn (array $row): Table => new Table(Rows::text($row['table_id']), Rows::integer($row['seats']), Rows::nullableText($row['game']), Rows::nullableText($row['leader'])), $tables),
            Rows::night($head['status']),
            array_map(static fn (array $row): Registration => new Registration(Rows::text($row['member']), Rows::boolean($row['guest']), Rows::registration($row['status']), Rows::nullableText($row['table_id'])), $registrations),
            array_map(static fn (array $row): string => Rows::text($row['game']), $candidates),
            $ballots,
            Rows::integer($head['version']),
        );
    }

    private function writeTables(int $sequence, GameNight $night): void
    {
        $kept = array_map(
            static fn (array $row): array => [Rows::text($row['table_id']), Rows::integer($row['seats']), Rows::nullableText($row['game']), Rows::nullableText($row['leader'])],
            $this->rows('SELECT table_id, seats, game, leader FROM '.TableRecord::TABLE.' WHERE night IN (?) ORDER BY position', [$sequence]),
        );

        if ($kept === array_map(static fn (Table $table): array => [$table->id, $table->seats, $table->game, $table->leader], $night->tables)) {
            return;
        }

        $this->connection->delete(TableRecord::TABLE, ['night' => $sequence]);

        foreach ($night->tables as $position => $table) {
            $this->connection->insert(TableRecord::TABLE, [
                'night' => $sequence,
                'table_id' => $table->id,
                'position' => $position,
                'seats' => $table->seats,
                'game' => $table->game,
                'leader' => $table->leader,
            ]);
        }
    }

    private function writeCandidates(int $sequence, GameNight $night): void
    {
        $kept = array_map(
            static fn (array $row): string => Rows::text($row['game']),
            $this->rows('SELECT game FROM '.CandidateRecord::TABLE.' WHERE night IN (?) ORDER BY position', [$sequence]),
        );

        if ($kept === $night->candidates) {
            return;
        }

        $this->connection->delete(CandidateRecord::TABLE, ['night' => $sequence]);

        foreach ($night->candidates as $position => $game) {
            $this->connection->insert(CandidateRecord::TABLE, ['night' => $sequence, 'game' => $game, 'position' => $position]);
        }
    }

    /**
     * Writes the sign-ups that differ only: a night of a hundred members changes by one or two at a time. A sign-up keeps
     * its position as long as the order allows it.
     */
    private function writeRegistrations(int $sequence, GameNight $night): void
    {
        $kept = [];

        foreach ($this->rows('SELECT member, position, guest, status, table_id, vote FROM '.RegistrationRecord::TABLE.' WHERE night IN (?)', [$sequence]) as $row) {
            $kept[Rows::text($row['member'])] = [
                'position' => Rows::integer($row['position']),
                'guest' => Rows::boolean($row['guest']),
                'status' => Rows::text($row['status']),
                'table_id' => Rows::nullableText($row['table_id']),
                'vote' => Rows::nullableText($row['vote']),
            ];
        }

        $last = 0;
        $types = ['guest' => Types::BOOLEAN];

        foreach ($night->registrations as $registration) {
            $before = $kept[$registration->member] ?? null;
            unset($kept[$registration->member]);
            $last = null === $before ? $last + 1 : max($last + 1, $before['position']);
            $values = [
                'position' => $last,
                'guest' => $registration->guest,
                'status' => $registration->status->value,
                'table_id' => $registration->table,
                'vote' => $night->ballots[$registration->member] ?? null,
            ];

            if (null === $before) {
                $this->connection->insert(RegistrationRecord::TABLE, ['night' => $sequence, 'member' => $registration->member] + $values, $types);
            } elseif ($before !== $values) {
                $this->connection->update(RegistrationRecord::TABLE, $values, ['night' => $sequence, 'member' => $registration->member], $types);
            }
        }

        foreach (array_keys($kept) as $member) {
            $this->connection->delete(RegistrationRecord::TABLE, ['night' => $sequence, 'member' => $member]);
        }
    }

    /**
     * Whether the transaction of the application can only be rolled back.
     */
    private function isUndone(): bool
    {
        return $this->connection->isTransactionActive() && $this->connection->isRollbackOnly();
    }

    private function sequence(string $id): ?int
    {
        // The driver of PostgreSQL cuts a text at its first null character, and would find another night.
        if (str_contains($id, "\0")) {
            return null;
        }

        $sequence = $this->connection->fetchOne('SELECT seq FROM '.NightRecord::TABLE.' WHERE id = ?', [$id]);

        return false === $sequence ? null : Rows::integer($sequence);
    }
}
