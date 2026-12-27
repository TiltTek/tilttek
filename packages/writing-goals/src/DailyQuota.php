<?php

declare(strict_types=1);

namespace Tilttek\WritingGoals;

/**
 * What a writing day of the plan asks for.
 */
final readonly class DailyQuota
{
    public function __construct(
        public Day $day,
        public int $quota,
    ) {
    }
}
