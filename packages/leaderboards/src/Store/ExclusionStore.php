<?php

declare(strict_types=1);

namespace Tilttek\Leaderboards\Store;

use Phil\Resource\ResourceReference;
use Tilttek\Leaderboards\Exclusion;

/**
 * Where the exclusions are kept: one per member, board — or every board — and start.
 */
interface ExclusionStore
{
    /**
     * Keeps the exclusion, in place of the one of the same member, board and start.
     */
    public function save(Exclusion $exclusion): void;

    /**
     * The member's exclusions, by start, then board — every board first.
     *
     * @return list<Exclusion>
     */
    public function of(ResourceReference $member): array;

    /**
     * The exclusions that may concern the board: its own and those of every board.
     *
     * @return list<Exclusion>
     */
    public function concerning(string $board): array;

    /**
     * @return int how many exclusions of the member were removed
     */
    public function eraseMember(ResourceReference $member): int;
}
