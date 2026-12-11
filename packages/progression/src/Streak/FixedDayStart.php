<?php

declare(strict_types=1);

namespace Tilttek\Progression\Streak;

use Override;
use Tilttek\Activity\Activity;
use Tilttek\Progression\Contract\DayStartResolver;
use Tilttek\Progression\Exception\InvalidProgression;

/**
 * One time every member's day starts at, midnight by default.
 */
final readonly class FixedDayStart implements DayStartResolver
{
    public int $minutes;

    public function __construct(int $minutes = 0)
    {
        $this->minutes = StreakUnit::dayStart($minutes);
    }

    /**
     * The time written `HH:MM`, such as `04:00`.
     *
     * @throws InvalidProgression
     */
    public static function at(string $time): self
    {
        return new self(StreakUnit::minutes($time) ?? throw InvalidProgression::because(\sprintf('A day starts at a time written HH:MM, from 00:00 to 23:59; "%s" is not one.', $time)));
    }

    #[Override]
    public function dayStartFor(Activity $activity): int
    {
        return $this->minutes;
    }
}
