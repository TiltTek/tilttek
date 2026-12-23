<?php

declare(strict_types=1);

namespace Tilttek\Travel;

/**
 * A stretch two itineraries both travel. Whether the groups meet on it depends on when each passes: compare the stages
 * of their journeys at these positions.
 */
final readonly class SharedStretch
{
    public int $metres;

    /**
     * @param list<string> $places    in the order of the first itinerary
     * @param int          $from      metres from the start of the first itinerary
     * @param int          $to        metres from the start of the first itinerary
     * @param int          $otherFrom metres from the start of the other itinerary, where it enters the stretch
     * @param int          $otherTo   metres from the start of the other itinerary, where it leaves the stretch
     * @param bool         $sameWay   false when the two travel it in opposite directions
     */
    public function __construct(
        public array $places,
        public int $from,
        public int $to,
        public int $otherFrom,
        public int $otherTo,
        public bool $sameWay,
    ) {
        $this->metres = $to - $from;
    }
}
