<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Tests\Unit\Fixture;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Leaderboards\League\League;
use Tilttek\Leaderboards\League\Membership;
use Tilttek\Leaderboards\League\Settlement;
use Tilttek\Leaderboards\Snapshot;
use Tilttek\Leaderboards\Store\LeagueStore;
use Tilttek\Leaderboards\Store\SnapshotStore;

/**
 * The snapshots and the leagues as a run sees them when another run took and settled the same ones meanwhile: no
 * snapshot is ever found, and the weeks unsettled stay those read first. The writes go to the stores given.
 */
final class StaleReads implements SnapshotStore, LeagueStore
{
    /** @var array<string, list<string>> */
    private array $unsettled = [];

    public function __construct(
        private readonly SnapshotStore $snapshots,
        private readonly LeagueStore $leagues,
    ) {
    }

    #[Override]
    public function save(Snapshot $snapshot): bool
    {
        return $this->snapshots->save($snapshot);
    }

    #[Override]
    public function find(string $board, string $period): ?Snapshot
    {
        return null;
    }

    #[Override]
    public function placings(ResourceReference $member): array
    {
        return $this->snapshots->placings($member);
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        return $this->snapshots->eraseMember($member) + $this->leagues->eraseMember($member);
    }

    #[Override]
    public function tier(string $board, ResourceReference $member): ?string
    {
        return $this->leagues->tier($board, $member);
    }

    #[Override]
    public function membership(string $board, string $week, ResourceReference $member): ?Membership
    {
        return $this->leagues->membership($board, $week, $member);
    }

    #[Override]
    public function join(string $board, string $week, ResourceReference $member, string $tier, DateTimeImmutable $at, int $size, int $cohort = League::NO_COHORT): Membership
    {
        return $this->leagues->join($board, $week, $member, $tier, $at, $size, $cohort);
    }

    #[Override]
    public function division(string $board, string $week, string $tier, int $division): array
    {
        return $this->leagues->division($board, $week, $tier, $division);
    }

    #[Override]
    public function memberships(string $board, string $week): array
    {
        return $this->leagues->memberships($board, $week);
    }

    #[Override]
    public function isSettled(string $board, string $week): bool
    {
        return $this->leagues->isSettled($board, $week);
    }

    #[Override]
    public function unsettled(string $board): array
    {
        return $this->unsettled[$board] ??= $this->leagues->unsettled($board);
    }

    #[Override]
    public function settle(Settlement $settlement, array $tiers): bool
    {
        return $this->leagues->settle($settlement, $tiers);
    }

    #[Override]
    public function tiersOf(ResourceReference $member): array
    {
        return $this->leagues->tiersOf($member);
    }

    #[Override]
    public function membershipsOf(ResourceReference $member): array
    {
        return $this->leagues->membershipsOf($member);
    }
}
