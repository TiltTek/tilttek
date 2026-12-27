<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Types\Types;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Collections\CollectionKey;
use Tilttek\Collections\Copy;
use Tilttek\Collections\Source;
use Tilttek\Collections\Store\CopyStore;

/**
 * The copies in `tilttek_collections_copy`, through a DBAL connection: one row per identifier. The key
 * each was given under is in `tilttek_collections_claim`, with the member it was given to, inserted first by a
 * statement that writes nothing when the key is already there; a copy changes hands by an update that names its owner, so that
 * two trades of the same copy cannot both pass.
 */
final readonly class DbalCopyStore implements CopyStore
{
    private const string COLUMNS = 'id, item, owner, source, acquired_at, tradable, moved, foil';

    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function add(Copy $copy, CollectionKey $key): bool
    {
        return $this->connection->transactional(static function (Connection $connection) use ($copy, $key): bool {
            $claimed = $connection->executeStatement(
                Rows::ignoring($connection->getDatabasePlatform(), \sprintf('INTO %s (copy_key, copy, member) VALUES (?, ?, ?)', CollectionsTables::CLAIMS), 'copy_key'),
                [$key->value, $copy->id, $copy->owner->toString()],
            );

            if (0 === Rows::integer($claimed)) {
                return false;
            }

            $connection->executeStatement(
                \sprintf('INSERT INTO %s (%s) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', CollectionsTables::COPIES, self::COLUMNS),
                [$copy->id, $copy->item, $copy->owner->toString(), $copy->source->value, Rows::utc($copy->acquiredAt), $copy->tradable, $copy->moved, $copy->foil],
                [ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, Types::DATETIME_IMMUTABLE, ParameterType::BOOLEAN, ParameterType::BOOLEAN, ParameterType::BOOLEAN],
            );

            return true;
        });
    }

    #[Override]
    public function given(CollectionKey $key): ?Copy
    {
        return $this->read(\sprintf('WHERE id = (SELECT copy FROM %s WHERE copy_key = ?)', CollectionsTables::CLAIMS), [$key->value])[0] ?? null;
    }

    #[Override]
    public function claimsOf(ResourceReference $member): array
    {
        return array_map(
            static fn (array $row): array => ['key' => Rows::text($row['copy_key']), 'copy' => Rows::text($row['copy'])],
            $this->connection->fetchAllAssociative(\sprintf('SELECT copy_key, copy FROM %s WHERE %s ORDER BY copy_key', CollectionsTables::CLAIMS, Rows::same('member')), [$member->toString(), $member->toString()]),
        );
    }

    #[Override]
    public function find(string $id): ?Copy
    {
        return $this->read('WHERE id = ?', [$id])[0] ?? null;
    }

    #[Override]
    public function ofMember(ResourceReference $member): array
    {
        return $this->read('WHERE '.Rows::same('owner'), [$member->toString(), $member->toString()]);
    }

    #[Override]
    public function reassign(string $id, ResourceReference $from, ResourceReference $to): bool
    {
        return 0 < $this->connection->executeStatement(
            \sprintf('UPDATE %s SET owner = ?, moved = ? WHERE id = ? AND %s', CollectionsTables::COPIES, Rows::same('owner')),
            [$to->toString(), true, $id, $from->toString(), $from->toString()],
            [ParameterType::STRING, ParameterType::BOOLEAN],
        );
    }

    #[Override]
    public function takeBack(CollectionKey $key, ResourceReference $member): bool
    {
        $copy = $this->given($key);

        return $copy instanceof Copy && 0 < $this->remove('id = ? AND moved = ? AND '.Rows::same('owner'), [$copy->id, false, $member->toString(), $member->toString()], [ParameterType::STRING, ParameterType::BOOLEAN]);
    }

    #[Override]
    public function consume(string $id, ResourceReference $member): bool
    {
        return 0 < $this->remove('id = ? AND '.Rows::same('owner'), [$id, $member->toString(), $member->toString()]);
    }

    #[Override]
    public function forget(Source $source, ?DateTimeImmutable $since): int
    {
        if (!$since instanceof DateTimeImmutable) {
            return $this->remove('source = ? AND moved = ?', [$source->value, false], [ParameterType::STRING, ParameterType::BOOLEAN]);
        }

        return $this->remove('source = ? AND moved = ? AND acquired_at >= ?', [$source->value, false, Rows::utc($since)], [ParameterType::STRING, ParameterType::BOOLEAN, Types::DATETIME_IMMUTABLE]);
    }

    #[Override]
    public function eraseOwner(ResourceReference $member): int
    {
        return $this->connection->transactional(function (Connection $connection) use ($member): int {
            $connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s', CollectionsTables::CLAIMS, Rows::same('member')), [$member->toString(), $member->toString()]);

            return $this->remove(Rows::same('owner'), [$member->toString(), $member->toString()]);
        });
    }

    /**
     * Removes the copies a condition names, then the keys whose copy is gone; returns how many copies.
     *
     * @param list<mixed>                $parameters
     * @param list<ParameterType|string> $types
     */
    private function remove(string $where, array $parameters, array $types = []): int
    {
        return $this->connection->transactional(static function (Connection $connection) use ($where, $parameters, $types): int {
            $ids = $connection->fetchFirstColumn(\sprintf('SELECT id FROM %s WHERE %s', CollectionsTables::COPIES, $where), $parameters, $types);
            $removed = Rows::integer($connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s', CollectionsTables::COPIES, $where), $parameters, $types));

            foreach (array_chunk($ids, 500) as $chunk) {
                $connection->executeStatement(
                    \sprintf('DELETE FROM %1$s WHERE copy IN (?) AND NOT EXISTS (SELECT 1 FROM %2$s WHERE %2$s.id = %1$s.copy)', CollectionsTables::CLAIMS, CollectionsTables::COPIES),
                    [$chunk],
                    [ArrayParameterType::STRING],
                );
            }

            return $removed;
        });
    }

    /**
     * @param list<mixed> $parameters
     *
     * @return list<Copy>
     */
    private function read(string $where, array $parameters): array
    {
        return array_map(
            static fn (array $row): Copy => new Copy(
                Rows::text($row['id']),
                Rows::text($row['item']),
                Rows::reference($row['owner']),
                Source::from(Rows::text($row['source'])),
                Rows::date($row['acquired_at']),
                Rows::boolean($row['tradable']),
                Rows::boolean($row['moved']),
                Rows::boolean($row['foil']),
            ),
            $this->connection->fetchAllAssociative(\sprintf('SELECT %s FROM %s %s ORDER BY acquired_at, id', self::COLUMNS, CollectionsTables::COPIES, $where), $parameters),
        );
    }
}
