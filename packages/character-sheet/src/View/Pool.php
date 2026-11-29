<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\View;

/**
 * A pool of charges as a sheet computes it: the most charges its formula gives, those spent, and those left, never
 * below 0 — a character who lost a level keeps what they spent.
 */
final readonly class Pool
{
    public function __construct(public int $maximum, public int $spent)
    {
    }

    public function remaining(): int
    {
        return max(0, $this->maximum - $this->spent);
    }

    /**
     * @return array{maximum: int, spent: int, remaining: int}
     */
    public function toArray(): array
    {
        return ['maximum' => $this->maximum, 'spent' => $this->spent, 'remaining' => $this->remaining()];
    }
}
