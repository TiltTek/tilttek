<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

use Tilttek\FantasyCalendar\Day;

/**
 * The days from a first to a last one, both included, in the calendar of the world: the days a world date covers.
 */
final readonly class Span
{
    public function __construct(public Day $first, public Day $last)
    {
    }

    /**
     * The number of days of the span, at least 1.
     */
    public function days(): int
    {
        return $this->last->number - $this->first->number + 1;
    }

    public function contains(Day $day): bool
    {
        return $day->number >= $this->first->number && $day->number <= $this->last->number;
    }
}
