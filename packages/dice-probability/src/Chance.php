<?php

declare(strict_types=1);

namespace Tilttek\DiceProbability;

use InvalidArgumentException;
use Tilttek\DiceProbability\Exact\Fraction;

/**
 * The probability of an event: exact, or estimated with its margin.
 */
final readonly class Chance
{
    public Fraction $remaining;

    /**
     * @param ?Fraction $remaining the probability that an explosion cut at its depth took part; zero when none
     * @param int       $turns     the independent tries the probability covers, one unless `withinTurns()` gave it
     *
     * @throws InvalidArgumentException when the turns are fewer than one
     */
    public function __construct(
        public Fraction $probability,
        public ?Estimate $estimate = null,
        ?Fraction $remaining = null,
        public int $turns = 1,
    ) {
        if ($turns < 1) {
            throw new InvalidArgumentException(\sprintf('A chance covers one turn or more; %d is not.', $turns));
        }

        $this->remaining = $remaining ?? Fraction::zero();
    }

    public function isEstimated(): bool
    {
        return $this->estimate instanceof Estimate;
    }

    /**
     * The margin of the probability at 95 % confidence; null when it is exact.
     */
    public function margin(): ?float
    {
        // 1 − (1 − p)ⁿ moves at most n times as far as p: the margin of one try, widened by the turns.
        return $this->estimate instanceof Estimate ? $this->estimate->margin() * $this->turns : null;
    }

    /**
     * The chance of succeeding at least once in so many independent tries, one a turn: 1 − (1 − p)ⁿ. A 5 or a 6 on a d6
     * — 1/3 — is 5/9 within two turns and 19/27 within three; `complement()` of the probability gives the 8/27 of
     * games still waiting after the third.
     *
     * @throws InvalidArgumentException when the turns are fewer than one
     */
    public function withinTurns(int $turns): self
    {
        if ($turns < 1) {
            throw new InvalidArgumentException(\sprintf('A chance covers one turn or more; %d is not.', $turns));
        }

        return new self($this->atLeastOnce($this->probability, $turns), $this->estimate, $this->atLeastOnce($this->remaining, $turns), $this->turns * $turns);
    }

    private function atLeastOnce(Fraction $probability, int $turns): Fraction
    {
        return $probability->complement()->power($turns)->complement();
    }
}
