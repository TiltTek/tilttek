<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Types\Types;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Leaderboards\Exclusion;
use Tilttek\Leaderboards\Store\ExclusionStore;

/**
 * The exclusions in `tilttek_leaderboards_exclusion`, through a DBAL connection: the row of the same member, board and
 * start replaced in one transaction. An exclusion of every board is kept under the board `*`, which no board is named.
 */
final readonly class DbalExclusionStore implements ExclusionStore
{
    private const string EVERY_BOARD = '*';

    private const string COLUMNS = 'member, board, starts_at, ends_at, reason, recorded_at, lifted_at';

    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function save(Exclusion $exclusion): void
    {
        $this->connection->transactional(static function (Connection $connection) use ($exclusion): void {
            $board = $exclusion->board ?? self::EVERY_BOARD;
            $connection->executeStatement(
                \sprintf('DELETE FROM %s WHERE %s AND board = ? AND starts_at = ?', LeaderboardsTables::EXCLUSIONS, Rows::same('member')),
                [$exclusion->member->toString(), $exclusion->member->toString(), $board, $exclusion->from],
                [3 => Types::DATETIME_UTC_IMMUTABLE],
            );
            Rows::assertFree($connection, LeaderboardsTables::EXCLUSIONS, 'member = ? AND board = ? AND starts_at = ?', [$exclusion->member->toString(), $board, $exclusion->from], [ParameterType::STRING, ParameterType::STRING, Types::DATETIME_UTC_IMMUTABLE]);
            $connection->insert(LeaderboardsTables::EXCLUSIONS, [
                'member' => $exclusion->member->toString(),
                'board' => $board,
                'starts_at' => $exclusion->from,
                'ends_at' => $exclusion->until,
                'reason' => $exclusion->reason,
                'recorded_at' => $exclusion->recordedAt,
                'lifted_at' => $exclusion->liftedAt,
            ], [ParameterType::STRING, ParameterType::STRING, Types::DATETIME_UTC_IMMUTABLE, Types::DATETIME_UTC_IMMUTABLE, ParameterType::STRING, Types::DATETIME_UTC_IMMUTABLE, Types::DATETIME_UTC_IMMUTABLE]);
        });
    }

    #[Override]
    public function of(ResourceReference $member): array
    {
        return $this->read('WHERE '.Rows::same('member').' ORDER BY starts_at, board', [$member->toString(), $member->toString()]);
    }

    #[Override]
    public function concerning(string $board): array
    {
        return $this->read('WHERE board IN (?, ?) ORDER BY member, starts_at', [$board, self::EVERY_BOARD]);
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        return Rows::integer($this->connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s', LeaderboardsTables::EXCLUSIONS, Rows::same('member')), [$member->toString(), $member->toString()]));
    }

    /**
     * @param list<string> $parameters
     *
     * @return list<Exclusion>
     */
    private function read(string $where, array $parameters): array
    {
        return array_map(
            static fn (array $row): Exclusion => new Exclusion(
                ResourceReference::fromString(Rows::text($row['member'])),
                self::EVERY_BOARD === $row['board'] ? null : Rows::text($row['board']),
                Rows::date($row['starts_at']),
                Rows::date($row['ends_at']),
                Rows::text($row['reason']),
                Rows::date($row['recorded_at']),
                null === $row['lifted_at'] ? null : Rows::date($row['lifted_at']),
            ),
            $this->connection->fetchAllAssociative(\sprintf('SELECT %s FROM %s %s', self::COLUMNS, LeaderboardsTables::EXCLUSIONS, $where), $parameters),
        );
    }
}
