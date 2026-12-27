<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Types\Types;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Collections\Loot\LootDrop;
use Tilttek\Collections\Loot\LootStore;

/**
 * The drops in `tilttek_collections_loot`, through a DBAL connection: one row per activity, inserted by a statement
 * that writes nothing when the row is already there.
 */
final readonly class DbalLootStore implements LootStore
{
    private const string COLUMNS = 'activity, member, day, verb, item, seed, copy_id, dropped_at';

    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function add(LootDrop $drop): bool
    {
        return 0 < $this->connection->executeStatement(
            Rows::ignoring($this->connection->getDatabasePlatform(), \sprintf('INTO %s (%s) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', CollectionsTables::LOOT, self::COLUMNS), 'activity'),
            [$drop->activity, $drop->member->toString(), $drop->day, $drop->verb, $drop->item, $drop->seed, $drop->copy, Rows::utc($drop->droppedAt)],
            [ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, Types::DATETIME_IMMUTABLE],
        );
    }

    #[Override]
    public function find(string $activity): ?LootDrop
    {
        return $this->read('WHERE activity = ?', [$activity])[0] ?? null;
    }

    #[Override]
    public function countOn(ResourceReference $member, string $day): int
    {
        return Rows::integer($this->connection->fetchOne(\sprintf('SELECT COUNT(*) FROM %s WHERE %s AND day = ?', CollectionsTables::LOOT, Rows::same('member')), [$member->toString(), $member->toString(), $day]));
    }

    #[Override]
    public function ofMember(ResourceReference $member): array
    {
        return $this->read('WHERE '.Rows::same('member'), [$member->toString(), $member->toString()]);
    }

    #[Override]
    public function forget(?DateTimeImmutable $since): int
    {
        if (!$since instanceof DateTimeImmutable) {
            return Rows::integer($this->connection->executeStatement(\sprintf('DELETE FROM %s', CollectionsTables::LOOT)));
        }

        return Rows::integer($this->connection->executeStatement(
            \sprintf('DELETE FROM %s WHERE dropped_at >= ?', CollectionsTables::LOOT),
            [Rows::utc($since)],
            [Types::DATETIME_IMMUTABLE],
        ));
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        return Rows::integer($this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s', CollectionsTables::LOOT, Rows::same('member')), [$member->toString(), $member->toString()]));
    }

    /**
     * @param list<mixed> $parameters
     *
     * @return list<LootDrop>
     */
    private function read(string $where, array $parameters): array
    {
        return array_map(
            static fn (array $row): LootDrop => new LootDrop(
                Rows::text($row['activity']),
                Rows::reference($row['member']),
                Rows::text($row['day']),
                Rows::text($row['verb']),
                Rows::text($row['item']),
                Rows::text($row['seed']),
                Rows::text($row['copy_id']),
                Rows::date($row['dropped_at']),
            ),
            $this->connection->fetchAllAssociative(\sprintf('SELECT %s FROM %s %s ORDER BY dropped_at, activity', self::COLUMNS, CollectionsTables::LOOT, $where), $parameters),
        );
    }
}
