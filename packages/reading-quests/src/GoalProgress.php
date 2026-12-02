<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuests;

/**
 * Where a reader stands on a goal: what is done, the target, and what an even pace through the year would have
 * reached by now. It says nothing to other readers.
 */
final readonly class GoalProgress
{
    public function __construct(
        public int $done,
        public int $target,
        public int $expected,
    ) {
    }

    public function isReached(): bool
    {
        return $this->done >= $this->target;
    }

    /**
     * What is left to reach the target, 0 once it is reached.
     */
    public function remaining(): int
    {
        return max(0, $this->target - $this->done);
    }

    /**
     * The share of the target done, from 0 to 100, rounded down.
     */
    public function percent(): int
    {
        return min(100, intdiv($this->done * 100, $this->target));
    }

    /**
     * How far ahead of an even pace the reader is; negative when behind.
     */
    public function ahead(): int
    {
        return $this->done - $this->expected;
    }
}
