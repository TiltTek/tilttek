<?php

declare(strict_types=1);

namespace Tilttek\Progression\Streak;

/**
 * Where a shared streak stands: the run the two members are on together, never which of them missed a day — only the
 * state of the streak shows, so that no one is blamed for breaking it.
 */
final readonly class SharedStreakStatus
{
    public function __construct(
        public SharedStreak $shared,
        public StreakStatus $status,
    ) {
    }
}
