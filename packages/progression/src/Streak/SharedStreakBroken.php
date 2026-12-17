<?php

declare(strict_types=1);

namespace Tilttek\Progression\Streak;

use DateTimeImmutable;

/**
 * A shared streak broke: the run the two members had reached together, the last unit both were active, and when it
 * was seen. Like its status, it never tells which of them missed the unit: both are told the same.
 */
final readonly class SharedStreakBroken
{
    public function __construct(
        public SharedStreak $shared,
        public int $length,
        public int $lastActive,
        public DateTimeImmutable $at,
    ) {
    }
}
