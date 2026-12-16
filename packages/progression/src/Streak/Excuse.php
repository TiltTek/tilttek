<?php

declare(strict_types=1);

namespace Tilttek\Progression\Streak;

use DateTimeImmutable;
use DateTimeZone;
use Tilttek\Progression\Exception\InvalidProgression;
use Tilttek\Progression\Names;

/**
 * A stretch of time the site excuses — an outage, a closure —: the days or weeks it touches, in each member's own day,
 * keep the streaks it names alive without adding to them, as a frozen unit does, for every member. It is kept apart
 * from the activity, so that a rebuild respects it.
 *
 * *The outage of Saturday night*: `new Excuse('outage-2026-12-12', new DateTimeImmutable('2026-12-12 22:00 UTC'), new
 * DateTimeImmutable('2026-12-13 03:00 UTC'))`.
 */
final readonly class Excuse
{
    public const int MAX_KEY_LENGTH = 255;

    /**
     * An excuse spans at most a year: the units it keeps are read one by one.
     */
    public const int MAX_DAYS = 366;

    /**
     * @param string       $key     what the site calls it, 1 to 255 bytes
     * @param list<string> $streaks the streaks it excuses; every streak when empty
     *
     * @throws InvalidProgression
     */
    public function __construct(
        public string $key,
        public DateTimeImmutable $from,
        public DateTimeImmutable $until,
        public array $streaks = [],
    ) {
        if ('' === $key || \strlen($key) > self::MAX_KEY_LENGTH) {
            throw InvalidProgression::because(\sprintf('An excuse key is 1 to %d bytes.', self::MAX_KEY_LENGTH));
        }

        if ($until <= $from || $until->getTimestamp() - $from->getTimestamp() > self::MAX_DAYS * 86400) {
            throw InvalidProgression::because(\sprintf('An excuse ends after it starts, at most %d days later.', self::MAX_DAYS));
        }

        foreach ($streaks as $streak) {
            Names::check($streak, 'streak');
        }
    }

    public function excuses(string $streak): bool
    {
        return [] === $this->streaks || \in_array($streak, $this->streaks, true);
    }

    /**
     * The units the excuse touches for a member whose days are read in the timezone and start at `dayStart`.
     *
     * @return list<int>
     */
    public function units(StreakUnit $unit, DateTimeZone $timezone, int $dayStart): array
    {
        // The end is excluded: an outage until midnight does not touch the next day.
        return range($unit->index($this->from, $timezone, $dayStart), $unit->index($this->until->modify('-1 second'), $timezone, $dayStart));
    }
}
