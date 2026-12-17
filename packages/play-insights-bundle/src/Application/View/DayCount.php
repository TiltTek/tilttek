<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Application\View;

/**
 * A count of one name — a badge, a die — on one day, written `Y-m-d`.
 */
final readonly class DayCount
{
    public function __construct(
        public string $day,
        public string $name,
        public int $count,
    ) {
    }
}
