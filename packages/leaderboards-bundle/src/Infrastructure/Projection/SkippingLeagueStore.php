<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Infrastructure\Projection;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Leaderboards\League\League;
use Tilttek\Leaderboards\League\Membership;
use Tilttek\Leaderboards\League\Settlement;
use Tilttek\Leaderboards\Store\LeagueStore;
use Tilttek\LeaderboardsBundle\Infrastructure\Exception\IdentifierTaken;

/**
 * The leagues as the projection fills them: the store still refuses a member whose identifier differs by final spaces
 * only from one the league knows, but the refusal is logged and does not stop the projection for all.
 */
final readonly class SkippingLeagueStore implements LeagueStore
{
    public function __construct(
        private LeagueStore $leagues,
        private SkippedMembers $skipped,
    ) {
    }

    /**
     * The membership given for a member refused is not kept: the projection reads nothing of it.
     */
    #[Override]
    public function join(string $board, string $week, ResourceReference $member, string $tier, DateTimeImmutable $at, int $size, int $cohort = League::NO_COHORT): Membership
    {
        try {
            return $this->leagues->join($board, $week, $member, $tier, $at, $size, $cohort);
        } catch (IdentifierTaken) {
            $this->skipped->log($member, \sprintf('the place in the league of the board "%s"', $board));

            return new Membership($board, $week, $member, $tier, 1, $at, cohort: $cohort);
        }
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
        return $this->leagues->unsettled($board);
    }

    /**
     * A week from before the store refused such a member may hold one: it stays to be settled.
     */
    #[Override]
    public function settle(Settlement $settlement, array $tiers): bool
    {
        try {
            return $this->leagues->settle($settlement, $tiers);
        } catch (IdentifierTaken) {
            $this->skipped->logWeek($settlement->board, $settlement->week);

            return false;
        }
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

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        return $this->leagues->eraseMember($member);
    }
}
