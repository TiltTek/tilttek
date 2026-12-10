<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats;

/**
 * The rolls of one kind of die, added up: how many, their total, and how often they came up at their highest and
 * their lowest face.
 */
final readonly class DieTally
{
    public function __construct(
        public int $faces,
        public int $rolls,
        public int $total,
        public int $highest,
        public int $lowest,
    ) {
    }

    public function average(): float
    {
        return $this->total / $this->rolls;
    }

    /**
     * What a fair die averages, to set the average against.
     */
    public function expectedAverage(): float
    {
        return ($this->faces + 1) / 2;
    }
}
