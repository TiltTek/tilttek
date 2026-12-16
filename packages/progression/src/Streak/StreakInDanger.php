<?php

declare(strict_types=1);

namespace Tilttek\Progression\Streak;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;

/**
 * A member who asked for it has not made the gesture of the day — or of the last day of the week — at the time they
 * chose: the run they are on, the unit still to make, and how many missed units the grace still forgives. The
 * application hands it to its notifications, in a plain tone.
 */
final readonly class StreakInDanger
{
    public function __construct(
        public string $streak,
        public ResourceReference $member,
        public int $current,
        public int $unit,
        public int $graceLeft,
        public DateTimeImmutable $at,
    ) {
    }
}
