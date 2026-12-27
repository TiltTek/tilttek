<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Event;

use Tilttek\CosplayContest\Entry;

/**
 * An entry left the contest, by its contestants, an organiser or an erasure.
 */
final readonly class EntryWithdrawn
{
    public function __construct(
        public string $contest,
        public Entry $entry,
    ) {
    }
}
