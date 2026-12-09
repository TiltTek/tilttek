<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress;

/**
 * How far a project has come: its steps done, in progress, and in all.
 */
final readonly class Progress
{
    public function __construct(
        public int $done,
        public int $inProgress,
        public int $total,
    ) {
    }

    /**
     * The share of the steps done, 0 to 100, rounded down: 100 only once every step is done.
     */
    public function percent(): int
    {
        return 0 === $this->total ? 0 : intdiv($this->done * 100, $this->total);
    }

    /**
     * Whether the project has steps and every one is done.
     */
    public function isComplete(): bool
    {
        return $this->total > 0 && $this->done === $this->total;
    }
}
