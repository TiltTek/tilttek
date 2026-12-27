<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Domain\Event;

use Tilttek\CosplayContest\Entry;
use Tilttek\CosplayContest\Status;

/**
 * An entry was registered, or put on the waitlist when its division was full.
 */
final readonly class EntryRegistered
{
    public function __construct(
        public string $contest,
        public Entry $entry,
        public Status $status,
    ) {
    }
}
