<?php

declare(strict_types=1);

namespace Tilttek\FantasyCalendar\Earth;

use DateTimeImmutable;
use DateTimeInterface;
use Tilttek\FantasyCalendar\Exception\OutOfRange;

/**
 * When the moon of the Earth crosses the horizon of a place, for a campaign set on Earth: a door that opens at the first
 * moonrise after the party arrives. A {@see \Tilttek\FantasyCalendar\Moon} has phases alone, by the day; this moon has
 * hours, and needs a place, a date of the Gregorian calendar and a time zone.
 *
 * The times are good to a few minutes, for a flat horizon at sea level: mountains, and the weather, are the story's.
 */
final readonly class MoonHorizon
{
    /**
     * The years the moon is computed for: beyond, the slowing of the Earth's rotation is not known well enough.
     */
    public const int FIRST_YEAR = 1000;

    public const int LAST_YEAR = 2999;

    /**
     * How far apart the moon is looked at, in seconds. A passage shorter than that goes less than the precision of the
     * position above or below the horizon.
     */
    private const int STEP = 300;

    /**
     * The refraction of the air at the horizon, in degrees, and the part of the parallax that is left once the moon's own
     * radius is counted: the moon rises when its upper edge shows.
     */
    private const float REFRACTION = 0.5667;

    private const float PARALLAX = 0.7275;

    public function __construct(private Place $place)
    {
    }

    /**
     * @throws OutOfRange when the year is out of 1000 to 2999
     */
    public function isUp(DateTimeInterface $moment): bool
    {
        return $this->up($this->timestamp($moment));
    }

    /**
     * The first rise after a moment, whatever the midnights between them, in the time zone of the moment. A moon already
     * up sets first. Near the poles, the next rise may be weeks away; it always comes, since the moon goes north and south
     * of the equator every month.
     *
     * @throws OutOfRange when the year is out of 1000 to 2999
     */
    public function nextRise(DateTimeImmutable $after): DateTimeImmutable
    {
        $from = $this->timestamp($after);

        do {
            $rise = $this->crossing($from, $from + self::STEP, true);
            $from += self::STEP;
        } while (null === $rise);

        return $this->moment($rise, $after);
    }

    /**
     * The moon during the civil day of a moment, from midnight to midnight in the time zone of that moment.
     *
     * @throws OutOfRange when the year is out of 1000 to 2999
     */
    public function day(DateTimeImmutable $moment): MoonDay
    {
        $this->timestamp($moment);
        $midnight = $moment->setTime(0, 0);
        // A crossing is the first second on the other side: from the second before midnight, one at midnight is seen.
        $start = $midnight->getTimestamp() - 1;
        $end = $midnight->modify('+1 day')->getTimestamp() - 1;
        $rise = null;
        $set = null;

        for ($from = $start; $from < $end; $from += self::STEP) {
            $to = min($from + self::STEP, $end);
            $rise ??= $this->crossing($from, $to, true);
            $set ??= $this->crossing($from, $to, false);
        }

        return new MoonDay(
            match (true) {
                null !== $rise || null !== $set => MoonPresence::CrossesHorizon,
                $this->up($end) => MoonPresence::AlwaysUp,
                default => MoonPresence::AlwaysDown,
            },
            null === $rise ? null : $this->moment($rise, $moment),
            null === $set ? null : $this->moment($set, $moment),
        );
    }

    /**
     * The first second the moon is up, or down when it sets, if it changes sides that way between two moments.
     */
    private function crossing(int $from, int $to, bool $rising): ?int
    {
        if ($this->up($from) === $rising || $this->up($to) !== $rising) {
            return null;
        }

        while ($to - $from > 1) {
            $middle = intdiv($from + $to, 2);

            if ($this->up($middle) === $rising) {
                $to = $middle;
            } else {
                $from = $middle;
            }
        }

        return $to;
    }

    private function up(int $timestamp): bool
    {
        $moon = MoonPosition::at($timestamp);

        return $moon->altitudeOver($this->place) >= self::PARALLAX * $moon->parallax - self::REFRACTION;
    }

    private function moment(int $timestamp, DateTimeImmutable $like): DateTimeImmutable
    {
        return new DateTimeImmutable('@'.$timestamp)->setTimezone($like->getTimezone());
    }

    private function timestamp(DateTimeInterface $moment): int
    {
        $year = (int) $moment->format('Y');

        if ($year < self::FIRST_YEAR || $year > self::LAST_YEAR) {
            throw OutOfRange::because(\sprintf('The moon of the Earth is computed from the year %d to %d; it is %d.', self::FIRST_YEAR, self::LAST_YEAR, $year));
        }

        return $moment->getTimestamp();
    }
}
