<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline\Tests\Unit\Fixture;

use Tilttek\FantasyCalendar\Calendar;
use Tilttek\FantasyCalendar\Day;
use Tilttek\FantasyCalendar\LeapCycle;
use Tilttek\FantasyCalendar\LeapRule;
use Tilttek\FantasyCalendar\Month;

/**
 * The calendar of the tests: four months of 30 days, and between the second and the third a festival of one day in
 * the leap years only — every fourth year from year 0 —, outside the week.
 */
final class World
{
    public static function calendar(): Calendar
    {
        return new Calendar('reckoning', 'The Reckoning', [
            new Month('thaw', 'Thaw', 30),
            new Month('bloom', 'Bloom', 30),
            new Month('festival', 'Festival', 0, 1, false),
            new Month('harvest', 'Harvest', 30),
            new Month('frost', 'Frost', 30),
        ], ['One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven'], 0, new LeapRule([new LeapCycle(4)]));
    }

    /**
     * A calendar whose first and last months have days in the leap years only.
     */
    public static function sparse(): Calendar
    {
        return new Calendar('sparse', 'Sparse', [
            new Month('eve', 'Eve', 0, 1),
            new Month('only', 'Only', 10),
            new Month('morrow', 'Morrow', 0, 1),
        ], ['Day'], 0, new LeapRule([new LeapCycle(4)]));
    }

    public static function day(int $year, int $month, int $day): Day
    {
        return self::calendar()->day($year, $month, $day);
    }
}
