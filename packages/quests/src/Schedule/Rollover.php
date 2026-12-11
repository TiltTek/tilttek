<?php

declare(strict_types=1);

namespace Tilttek\Quests\Schedule;

use DateTimeImmutable;
use DateTimeZone;
use Tilttek\Quests\Exception\InvalidQuest;

/**
 * The time a club's day turns over, in the club's timezone: at 04:00 in Montréal, the game finished at 00:10 counts
 * for the evening before. Each day is named by the date it starts on, `2026-12-10`, and lasts from its rollover,
 * included, to the next, excluded — 23 or 25 hours when the clocks change.
 */
final readonly class Rollover
{
    public function __construct(
        public DateTimeZone $timezone,
        public int $hour = 0,
        public int $minute = 0,
    ) {
        if ($hour < 0 || $hour > 23 || $minute < 0 || $minute > 59) {
            throw InvalidQuest::because(\sprintf('A day turns over at a time from 00:00 to 23:59; %02d:%02d is not one.', $hour, $minute));
        }
    }

    /**
     * The rollover written `HH:MM`, such as `04:00`.
     *
     * @throws InvalidQuest
     */
    public static function at(string $time, DateTimeZone $timezone): self
    {
        if (1 !== preg_match('/^(?<hour>\d{2}):(?<minute>\d{2})$/D', $time, $parts)) {
            throw InvalidQuest::because(\sprintf('A day turns over at a time written HH:MM; "%s" is not one.', $time));
        }

        return new self($timezone, (int) $parts['hour'], (int) $parts['minute']);
    }

    /**
     * The day a moment falls in.
     */
    public function dayOf(DateTimeImmutable $moment): string
    {
        $date = $moment->setTimezone($this->timezone)->format('Y-m-d');

        return $moment < $this->startOf($date) ? $this->midnight($date)->modify('-1 day')->format('Y-m-d') : $date;
    }

    /**
     * When a day starts. A rollover the clocks skip that day starts it at the first moment after the gap.
     */
    public function startOf(string $day): DateTimeImmutable
    {
        return $this->midnight($day)->setTime($this->hour, $this->minute);
    }

    /**
     * When a day ends: the start of the next one, when its quests come back.
     */
    public function endOf(string $day): DateTimeImmutable
    {
        return $this->startOf($this->midnight($day)->modify('+1 day')->format('Y-m-d'));
    }

    /**
     * The day at midnight in the club's timezone — or just after, where the clocks skip midnight.
     */
    private function midnight(string $day): DateTimeImmutable
    {
        $midnight = DateTimeImmutable::createFromFormat('!Y-m-d', $day, $this->timezone);

        if (false === $midnight || $midnight->format('Y-m-d') !== $day) {
            throw InvalidQuest::because(\sprintf('"%s" is not a day written Y-m-d.', $day));
        }

        return $midnight;
    }
}
