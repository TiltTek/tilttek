<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Application\View;

use Tilttek\PlayInsightsBundle\Domain\StepOutcome;

/**
 * How often a quest step was started, succeeded and failed over a period.
 */
final readonly class StepCompletion
{
    public function __construct(
        public string $quest,
        public string $step,
        public int $started = 0,
        public int $succeeded = 0,
        public int $failed = 0,
    ) {
    }

    /**
     * The same step with the count added to the outcome's.
     */
    public function counted(StepOutcome $outcome, int $count): self
    {
        return match ($outcome) {
            StepOutcome::Started => clone ($this, ['started' => $this->started + $count]),
            StepOutcome::Succeeded => clone ($this, ['succeeded' => $this->succeeded + $count]),
            StepOutcome::Failed => clone ($this, ['failed' => $this->failed + $count]),
        };
    }

    /**
     * The share of starts that succeeded, from 0 to 1; null without a start.
     */
    public function successRate(): ?float
    {
        return 0 === $this->started ? null : $this->succeeded / $this->started;
    }
}
