<?php

declare(strict_types=1);

namespace Tilttek\Travel\Sea;

use Tilttek\Travel\Exception\InvalidTravel;
use Tilttek\Travel\Guard;
use Tilttek\Travel\Map\MapPoint;
use Tilttek\Travel\Planner;

/**
 * A wreck left to the currents, watch after watch. On a map whose edges join, give each point to `WrappedMap::place()`.
 */
final readonly class Drift
{
    public const int MAX_CURRENTS = 100;

    /** The sine of a whole degree in millionths, so the sums stay in integers and give the same metre everywhere. */
    private const int MILLION = 1_000_000;

    private const int MINUTES_PER_HOUR = 60;

    /** @var non-empty-list<Current> */
    public array $currents;

    public int $startsAt;

    public int $endsAt;

    /**
     * @param int                       $startsAt the fictional minute the wreck is left to the sea, 0 to 10^15
     * @param array<array-key, Current> $currents 1 to 100, in order
     */
    public function __construct(public MapPoint $start, int $startsAt, array $currents)
    {
        if ([] === $currents || \count($currents) > self::MAX_CURRENTS) {
            throw InvalidTravel::because(\sprintf('A drift follows 1 to %d currents, not %d.', self::MAX_CURRENTS, \count($currents)));
        }

        $this->startsAt = Guard::between($startsAt, 0, Planner::MAX_MINUTE, 'The minute a drift starts at');
        $this->currents = array_values($currents);
        $this->endsAt = $startsAt + array_sum(array_map(static fn (Current $current): int => $current->minutes, $this->currents));
    }

    /**
     * The mark to note on the map at the end of each watch.
     *
     * @return non-empty-list<DriftMark>
     *
     * @throws InvalidTravel when the wreck drifts further than a point can be
     */
    public function marks(): array
    {
        $marks = [];
        $minute = $this->startsAt;

        foreach ($this->currents as $current) {
            $minute += $current->minutes;
            $marks[] = new DriftMark($minute, $this->at($minute));
        }

        return $marks;
    }

    /**
     * Where the wreck is when the group arrives, to the nearest metre: at the end of a watch as within one.
     *
     * @throws InvalidTravel when no current is known at that minute, or the wreck is further than a point can be
     */
    public function at(int $minute): MapPoint
    {
        $left = Guard::between($minute, $this->startsAt, $this->endsAt, 'The minute of a drift') - $this->startsAt;
        $east = 0;
        $north = 0;

        foreach ($this->currents as $current) {
            $minutes = min($left, $current->minutes);
            $left -= $minutes;
            $east += $current->metresPerHour * $minutes * $this->sine($current->heading);
            $north += $current->metresPerHour * $minutes * $this->sine($current->heading + 90);
        }

        return new MapPoint($this->start->east + $this->metres($east), $this->start->north + $this->metres($north));
    }

    private function sine(int $degrees): int
    {
        return (int) round(sin(deg2rad($degrees)) * self::MILLION);
    }

    private function metres(int $sum): int
    {
        return (int) round($sum / (self::MILLION * self::MINUTES_PER_HOUR));
    }
}
