<?php

declare(strict_types=1);

namespace Tilttek\Progression\Streak;

use Phil\Resource\ResourceReference;

/**
 * The time of day, in minutes after midnight in their timezone, a member asked to be told their streak is in danger,
 * and the last unit they were told of, so that they are told once a unit.
 */
final readonly class Reminder
{
    public function __construct(
        public string $streak,
        public ResourceReference $member,
        public int $minutes,
        public ?int $lastUnit = null,
    ) {
        StreakUnit::dayStart($minutes);
    }

    public function toldFor(int $unit): self
    {
        return new self($this->streak, $this->member, $this->minutes, $unit);
    }
}
