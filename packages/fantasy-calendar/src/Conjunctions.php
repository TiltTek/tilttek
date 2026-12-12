<?php

declare(strict_types=1);

namespace Tilttek\FantasyCalendar;

/**
 * The days on which two moons show the same phase, as {@see Moon::nextTogether()} found them: the next ones, or none —
 * either never, proven over the period of the two moons, or none up to the last day searched.
 */
final readonly class Conjunctions
{
    /**
     * @param list<int> $days  the day numbers, in order
     * @param bool      $never true only when the two moons can never show the phase together
     * @param int       $until the last day the search reached when it found fewer days than asked
     */
    public function __construct(
        public array $days,
        public bool $never,
        public int $until,
    ) {
    }

    public function first(): ?int
    {
        return $this->days[0] ?? null;
    }
}
