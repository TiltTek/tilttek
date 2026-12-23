<?php

declare(strict_types=1);

namespace Tilttek\Travel\Map;

/**
 * A side trip from a track to a place and back by the same way, as to a spring.
 */
final readonly class Detour
{
    /** The metres the side trip adds to the journey, there and back; 0 for a place on the track. */
    public int $metres;

    /**
     * @param int      $position metres from the start of the track, where the travellers leave it
     * @param MapPoint $leavesAt the same spot on the map
     * @param int      $away     metres from there to the place, in a straight line
     */
    public function __construct(public int $position, public MapPoint $leavesAt, public int $away)
    {
        $this->metres = 2 * $away;
    }
}
