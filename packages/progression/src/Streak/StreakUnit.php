<?php

declare(strict_types=1);

namespace Tilttek\Progression\Streak;

use DateTimeImmutable;
use DateTimeZone;
use Tilttek\Progression\Exception\InvalidProgression;

/**
 * What a streak counts: days, or ISO weeks from Monday. Each day or week has a number — days since 1 January 1970,
 * weeks since the Monday before it — read in the timezone of the member, so that midnight is theirs, and from the time
 * their day starts at: with a day that starts at 04:00, 01:00 still belongs to the day before.
 */
enum StreakUnit: string
{
    case Day = 'day';

    case Week = 'week';

    public const int MINUTES_A_DAY = 1440;

    /**
     * The number of the day or week holding the moment, in the timezone, for a day that starts so many minutes after
     * midnight.
     */
    public function index(DateTimeImmutable $moment, DateTimeZone $timezone, int $dayStart = 0): int
    {
        $local = $moment->setTimezone($timezone);

        // The wall clock decides, not the elapsed time: on the day the clocks change, 03:00 is still before 04:00.
        if ((int) $local->format('G') * 60 + (int) $local->format('i') < self::dayStart($dayStart)) {
            $local = $local->modify('-1 day');
        }

        if (self::Week === $this) {
            $local = $local->modify('monday this week');
        }

        $day = intdiv(new DateTimeImmutable($local->format('Y-m-d'), new DateTimeZone('UTC'))->getTimestamp(), 86400);

        return self::Day === $this ? $day : intdiv($day + 3, 7);
    }

    /**
     * The day (`2026-11-07`) or the week (`2026-W45`, read on its Thursday) a number stands for.
     */
    public function label(int $index): string
    {
        return self::Day === $this ? gmdate('Y-m-d', $index * 86400) : gmdate('o-\WW', 7 * $index * 86400);
    }

    /**
     * The minutes after midnight a day starts at, checked.
     *
     * @throws InvalidProgression
     */
    public static function dayStart(int $minutes): int
    {
        if ($minutes < 0 || $minutes >= self::MINUTES_A_DAY) {
            throw InvalidProgression::because(\sprintf('A day starts 0 to 1439 minutes after midnight; %d is not.', $minutes));
        }

        return $minutes;
    }

    /**
     * The minutes after midnight of a time written `HH:MM`, from `00:00` to `23:59`; null when it is not one.
     */
    public static function minutes(string $time): ?int
    {
        if (1 !== preg_match('/^(?<hour>[01]\d|2[0-3]):(?<minute>[0-5]\d)$/D', $time, $parts)) {
            return null;
        }

        return (int) $parts['hour'] * 60 + (int) $parts['minute'];
    }
}
