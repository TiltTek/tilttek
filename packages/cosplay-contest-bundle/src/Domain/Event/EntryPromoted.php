<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Event;

use Tilttek\CosplayContest\Entry;

/**
 * An entry left the waitlist for a place: tell its contestants.
 */
final readonly class EntryPromoted
{
    public function __construct(
        public string $contest,
        public Entry $entry,
    ) {
    }
}
