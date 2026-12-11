<?php

declare(strict_types=1);

namespace Tilttek\Badges\Contract;

use DateTimeImmutable;

/**
 * How many members are active and how many hold a badge, as the application counts them from its activity journal and
 * its awards, for the rarity of the badges and before a badge leaves the catalog.
 *
 * A database answers each with one query: the distinct members of the journal from a moment on, and, among them, those
 * holding the badge.
 */
interface Holders
{
    /**
     * How many distinct members recorded an activity from the moment on.
     */
    public function active(DateTimeImmutable $since): int;

    /**
     * How many distinct members hold the badge — among those active from the moment on, when one is given; withdrawn
     * awards do not count.
     */
    public function holding(string $badge, ?DateTimeImmutable $activeSince = null): int;
}
