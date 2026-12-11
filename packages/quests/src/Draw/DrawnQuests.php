<?php

declare(strict_types=1);

namespace Tilttek\Quests\Draw;

use DateTimeImmutable;

/**
 * A member's quests of the day from a pool: their codes, in the order drawn; the day and when it ends, when the next
 * draw comes; how many quests the pool holds, and how many of them were open when the day started. An empty draw
 * tells a pool without quests — `isEmptyPool()` — from a day none of them is open.
 */
final readonly class DrawnQuests
{
    /**
     * @param list<string> $quests
     */
    public function __construct(
        public string $pool,
        public string $day,
        public DateTimeImmutable $until,
        public array $quests,
        public int $pooled,
        public int $open,
    ) {
    }

    public function isEmptyPool(): bool
    {
        return 0 === $this->pooled;
    }
}
