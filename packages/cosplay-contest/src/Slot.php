<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest;

/**
 * The place of one entry in a running order: its position from 1, the second it goes on stage, counted from the
 * start of the show, and the seconds it has there.
 */
final readonly class Slot
{
    public function __construct(
        public int $position,
        public Entry $entry,
        public int $startsAt,
        public int $seconds,
    ) {
    }

    /**
     * The second the entry leaves the stage, counted from the start of the show.
     */
    public function endsAt(): int
    {
        return $this->startsAt + $this->seconds;
    }
}
