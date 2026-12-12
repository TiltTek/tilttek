<?php

declare(strict_types=1);

namespace Tilttek\Badges;

use Phil\Resource\ResourceReference;
use Tilttek\Badges\Contract\Friends;
use Tilttek\Badges\Exception\AccessDenied;

/**
 * Comparing badges with a friend: only the badges each one shows, which need no other consent, and only between members
 * the site holds for friends.
 */
final readonly class Comparisons
{
    public function __construct(
        private Badges $badges,
        private Friends $friends,
    ) {
    }

    /**
     * @throws AccessDenied when they are not friends
     */
    public function compare(ResourceReference $member, ResourceReference $friend): Comparison
    {
        if ($member->equals($friend) || !$this->friends->areFriends($member, $friend)) {
            throw AccessDenied::notFriends($member->toString(), $friend->toString());
        }

        $mine = $this->shown($member);
        $theirs = $this->shown($friend);
        $both = [];
        $onlyMine = [];
        $onlyTheirs = [];

        foreach ($this->badges->catalog()->all() as $badge) {
            $inMine = isset($mine[$badge->code]);
            $inTheirs = isset($theirs[$badge->code]);

            if ($inMine && $inTheirs) {
                $both[] = $badge;
            } elseif ($inMine) {
                $onlyMine[] = $badge;
            } elseif ($inTheirs) {
                $onlyTheirs[] = $badge;
            }
        }

        return new Comparison($both, $onlyMine, $onlyTheirs);
    }

    /**
     * @return array<string, true>
     */
    private function shown(ResourceReference $member): array
    {
        return array_fill_keys(array_map(static fn (Badge $badge): string => $badge->code, $this->badges->showcase($member)->shown), true);
    }
}
