<?php

declare(strict_types=1);

namespace Tilttek\Collections\Loot;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;

/**
 * Where the drops are kept, one per activity, written once even when two processes write the same drop at the same
 * moment.
 */
interface LootStore
{
    /**
     * Adds a drop; returns false, writing nothing, when the activity dropped before.
     */
    public function add(LootDrop $drop): bool;

    public function find(string $activity): ?LootDrop;

    /**
     * How many drops a member had on a day, against their daily cap.
     */
    public function countOn(ResourceReference $member, string $day): int;

    /**
     * A member's drops, by moment and then by activity.
     *
     * @return list<LootDrop>
     */
    public function ofMember(ResourceReference $member): array;

    /**
     * Removes the drops from a moment on — all of them when null —, before the activity is replayed; returns how many.
     */
    public function forget(?DateTimeImmutable $since): int;

    /**
     * Removes a member's drops; returns how many.
     */
    public function eraseMember(ResourceReference $member): int;
}
