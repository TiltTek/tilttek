<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Types\Types;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Badges\Contribution;
use Tilttek\Badges\Store\ProgressStore;

/**
 * The contributions in `tilttek_badges_contribution`, through a DBAL connection: one row per badge, path and activity,
 * inserted by a statement that writes nothing when the row is already there.
 */
final readonly class DbalProgressStore implements ProgressStore
{
    private const string COLUMNS = 'badge, path, activity, member, quantity, occurred_at, mark';

    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function add(Contribution $contribution): bool
    {
        $inserted = $this->connection->executeStatement(
            Rows::ignoring($this->connection->getDatabasePlatform(), \sprintf('INTO %s (%s) VALUES (?, ?, ?, ?, ?, ?, ?)', BadgesTables::CONTRIBUTIONS, self::COLUMNS), 'badge, path, activity'),
            [$contribution->badge, $contribution->path, $contribution->activity, $contribution->member->toString(), $contribution->quantity, Rows::utc($contribution->occurredAt), $contribution->mark],
            [ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::STRING, ParameterType::INTEGER, Types::DATETIME_IMMUTABLE, ParameterType::STRING],
        );

        return 0 < $inserted;
    }

    #[Override]
    public function remove(string $activity): array
    {
        return $this->connection->transactional(static function (Connection $connection) use ($activity): array {
            $removed = array_map(
                self::contribution(...),
                $connection->fetchAllAssociative(\sprintf('SELECT %s FROM %s WHERE activity = ? ORDER BY badge, path', self::COLUMNS, BadgesTables::CONTRIBUTIONS), [$activity]),
            );
            $connection->executeStatement(\sprintf('DELETE FROM %s WHERE activity = ?', BadgesTables::CONTRIBUTIONS), [$activity]);

            return $removed;
        });
    }

    #[Override]
    public function count(string $badge, string $path, ResourceReference $member): int
    {
        return Rows::integer($this->connection->fetchOne(\sprintf('SELECT COUNT(*) FROM %s WHERE %s AND badge = ? AND path = ?', BadgesTables::CONTRIBUTIONS, Rows::same('member')), [$member->toString(), $member->toString(), $badge, $path]));
    }

    #[Override]
    public function distinct(string $badge, string $path, ResourceReference $member): int
    {
        return Rows::integer($this->connection->fetchOne(\sprintf('SELECT COUNT(DISTINCT mark) FROM %s WHERE %s AND badge = ? AND path = ?', BadgesTables::CONTRIBUTIONS, Rows::same('member')), [$member->toString(), $member->toString(), $badge, $path]));
    }

    #[Override]
    public function quantity(string $badge, string $path, ResourceReference $member): int
    {
        return Rows::integer($this->connection->fetchOne(\sprintf('SELECT COALESCE(SUM(quantity), 0) FROM %s WHERE %s AND badge = ? AND path = ?', BadgesTables::CONTRIBUTIONS, Rows::same('member')), [$member->toString(), $member->toString(), $badge, $path]));
    }

    #[Override]
    public function moments(string $badge, string $path, ResourceReference $member): array
    {
        return array_map(
            Rows::date(...),
            $this->connection->fetchFirstColumn(\sprintf('SELECT occurred_at FROM %s WHERE %s AND badge = ? AND path = ? ORDER BY occurred_at', BadgesTables::CONTRIBUTIONS, Rows::same('member')), [$member->toString(), $member->toString(), $badge, $path]),
        );
    }

    #[Override]
    public function ofMember(ResourceReference $member): array
    {
        return array_map(
            self::contribution(...),
            $this->connection->fetchAllAssociative(\sprintf('SELECT %s FROM %s WHERE %s ORDER BY occurred_at, badge, path, activity', self::COLUMNS, BadgesTables::CONTRIBUTIONS, Rows::same('member')), [$member->toString(), $member->toString()]),
        );
    }

    #[Override]
    public function forget(?DateTimeImmutable $since): int
    {
        if (!$since instanceof DateTimeImmutable) {
            return Rows::integer($this->connection->executeStatement(\sprintf('DELETE FROM %s', BadgesTables::CONTRIBUTIONS)));
        }

        return Rows::integer($this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE occurred_at >= ?', BadgesTables::CONTRIBUTIONS), [Rows::utc($since)], [Types::DATETIME_IMMUTABLE]));
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        return Rows::integer($this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s', BadgesTables::CONTRIBUTIONS, Rows::same('member')), [$member->toString(), $member->toString()]));
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function contribution(array $row): Contribution
    {
        return new Contribution(
            Rows::text($row['badge']),
            Rows::text($row['path']),
            ResourceReference::fromString(Rows::text($row['member'])),
            Rows::text($row['activity']),
            Rows::integer($row['quantity']),
            Rows::date($row['occurred_at']),
            null === $row['mark'] ? null : Rows::text($row['mark']),
        );
    }
}
