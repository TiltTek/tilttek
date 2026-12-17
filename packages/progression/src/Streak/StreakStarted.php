<?php

declare(strict_types=1);

namespace Tilttek\Progression\Streak;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;

/**
 * A member's run on a streak began — their first, or one after a run that broke —: the moment to offer them the
 * reminder of a streak in danger, which stays off until they turn it on.
 */
final readonly class StreakStarted
{
    public function __construct(
        public string $streak,
        public ResourceReference $member,
        public int $unit,
        public DateTimeImmutable $at,
        public bool $resumed = false,
    ) {
    }
}
