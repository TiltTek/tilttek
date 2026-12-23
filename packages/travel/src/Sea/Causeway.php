<?php

declare(strict_types=1);

namespace Tilttek\Travel\Sea;

use Tilttek\Travel\Exception\InvalidTravel;
use Tilttek\Travel\Guard;
use Tilttek\Travel\Planner;

/**
 * A causeway the sea uncovers around each low tide, at fictional minutes. The tides come at a fixed interval, before
 * the one noted as well as after: an invented sea needs no harmonic prediction.
 */
final readonly class Causeway
{
    /** Twelve hours and twenty-five minutes, close to the tides of the Earth. */
    public const int DEFAULT_CYCLE = 745;

    public const int MAX_CYCLE = 100_000;

    public int $lowTideAt;

    public int $opensBefore;

    public int $closesAfter;

    public int $cycleMinutes;

    /**
     * @param int $lowTideAt    the fictional minute of any low tide, 0 to 10^15
     * @param int $opensBefore  the minutes the causeway is clear before a low tide
     * @param int $closesAfter  the minutes it stays clear after it
     * @param int $cycleMinutes from a low tide to the next, 2 to 100 000, longer than the causeway stays clear
     */
    public function __construct(int $lowTideAt, int $opensBefore, int $closesAfter, int $cycleMinutes = self::DEFAULT_CYCLE)
    {
        $this->lowTideAt = Guard::between($lowTideAt, 0, Planner::MAX_MINUTE, 'The minute of a low tide');
        $this->cycleMinutes = Guard::between($cycleMinutes, 2, self::MAX_CYCLE, 'The minutes between two low tides');
        $this->opensBefore = Guard::between($opensBefore, 0, $cycleMinutes, 'The minutes a causeway is clear before a low tide');
        $this->closesAfter = Guard::between($closesAfter, 0, $cycleMinutes, 'The minutes a causeway is clear after a low tide');
        $clear = $opensBefore + $closesAfter;

        if ($clear < 1 || $clear >= $cycleMinutes) {
            throw InvalidTravel::because(\sprintf('A causeway is clear for 1 to %d minutes of a tide of %d, not %d.', $cycleMinutes - 1, $cycleMinutes, $clear));
        }
    }

    /**
     * The first visit that leaves time to come back before the sea does, for a group at the causeway from a minute on.
     * It waits for the next low tide when the causeway is covered, or when too little time is left to cross twice.
     *
     * @param int  $from the fictional minute the group is ready to cross, 0 to 10^15
     * @param int  $out  the minutes to cross, at least 1, as `Transport::movingMinutes()` gives them
     * @param ?int $back the minutes to cross back, those of the way out when null
     *
     * @return ?CausewayVisit null when the causeway never stays clear long enough to cross and come back
     */
    public function visit(int $from, int $out, ?int $back = null): ?CausewayVisit
    {
        $back ??= $out;
        Guard::between($from, 0, Planner::MAX_MINUTE, 'The minute a group is ready to cross');
        Guard::between($out, 1, self::MAX_CYCLE, 'The minutes to cross a causeway');
        Guard::between($back, 1, self::MAX_CYCLE, 'The minutes to cross a causeway back');
        $clear = $this->opensBefore + $this->closesAfter;

        if ($out + $back > $clear) {
            return null;
        }

        $soonestReturn = $from + $out + $back;
        $untilClose = ($this->lowTideAt + $this->closesAfter - $soonestReturn) % $this->cycleMinutes;
        $closesAt = $soonestReturn + ($untilClose + $this->cycleMinutes) % $this->cycleMinutes;
        $opensAt = $closesAt - $clear;

        return new CausewayVisit($opensAt, $closesAt - $this->closesAfter, $closesAt, max($from, $opensAt), $out, $back);
    }
}
