<?php

declare(strict_types=1);

namespace Tilttek\Travel\Sea;

use Tilttek\Travel\Guard;

/**
 * What carries a wreck during a watch: a heading, a speed and how long they last.
 */
final readonly class Current
{
    /** Far beyond any current, for a sea where magic blows. */
    public const int MAX_METRES_PER_HOUR = 100_000;

    /** A week. */
    public const int MAX_MINUTES = 10_080;

    public int $heading;

    public int $metresPerHour;

    public int $minutes;

    /**
     * @param int $heading       the degrees it carries towards, clockwise from north, 0 to 359: 90 is east. A wind is
     *                           named after where it comes from, the opposite heading
     * @param int $metresPerHour 0 to 100 000; 0 in slack water
     * @param int $minutes       1 to 10 080
     */
    public function __construct(int $heading, int $metresPerHour, int $minutes)
    {
        $this->heading = Guard::between($heading, 0, 359, 'The heading of a current');
        $this->metresPerHour = Guard::between($metresPerHour, 0, self::MAX_METRES_PER_HOUR, 'The metres per hour of a current');
        $this->minutes = Guard::between($minutes, 1, self::MAX_MINUTES, 'The minutes of a current');
    }
}
