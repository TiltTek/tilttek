<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup;

use Tilttek\LookingForGroup\Exception\InvalidPost;

/**
 * A slot of every week in local time: a day and the minutes it starts and ends at, so that "Thursday 19:00 to 23:00"
 * is day 4, minutes 1140 to 1380. A slot ends on the day it starts; one past midnight is two slots.
 */
final readonly class WeeklySlot
{
    public const int MINUTES_PER_DAY = 1_440;

    private const string TIME = '/^(?<hours>[01]\d|2[0-3]):(?<minutes>[0-5]\d)$/D';

    /**
     * @param int $day the ISO day of the week, 1 for Monday to 7 for Sunday
     */
    private function __construct(
        public int $day,
        public int $startMinute,
        public int $endMinute,
    ) {
    }

    /**
     * @param int    $day   the ISO day of the week, 1 for Monday to 7 for Sunday
     * @param string $start `HH:MM`, from `00:00` to `23:59`
     * @param string $end   `HH:MM` after the start, `24:00` for midnight
     *
     * @throws InvalidPost
     */
    public static function on(int $day, string $start, string $end): self
    {
        if ($day < 1 || $day > 7) {
            throw InvalidPost::because(\sprintf('A day of the week runs from 1, Monday, to 7, Sunday; %d is not one.', $day));
        }

        $startMinute = self::minute($start);
        $endMinute = '24:00' === $end ? self::MINUTES_PER_DAY : self::minute($end);

        if ($endMinute <= $startMinute) {
            throw InvalidPost::because(\sprintf('A slot ends after it starts; %s is not after %s.', $end, $start));
        }

        return new self($day, $startMinute, $endMinute);
    }

    /**
     * The minute of the week the slot starts at, counted from Monday 00:00 in its own time zone.
     */
    public function weekStart(): int
    {
        return ($this->day - 1) * self::MINUTES_PER_DAY + $this->startMinute;
    }

    public function length(): int
    {
        return $this->endMinute - $this->startMinute;
    }

    private static function minute(string $time): int
    {
        if (1 !== preg_match(self::TIME, $time, $parts)) {
            throw InvalidPost::because(\sprintf('A time is written HH:MM, from 00:00 to 23:59; "%s" is not one.', $time));
        }

        return (int) $parts['hours'] * 60 + (int) $parts['minutes'];
    }
}
