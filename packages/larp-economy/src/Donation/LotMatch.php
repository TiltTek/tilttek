<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Donation;

/**
 * The pledges that make a quantity exactly, and what is taken from each, oldest pledge first.
 */
final readonly class LotMatch
{
    /**
     * @param list<Allocation> $allocations
     */
    public function __construct(
        public int $quantity,
        public array $allocations,
    ) {
    }

    /**
     * How many pledges the match takes from.
     */
    public function pledges(): int
    {
        return \count($this->allocations);
    }

    /**
     * The units taken from the pledge, 0 when the match does not take from it.
     */
    public function unitsFrom(string $pledge): int
    {
        foreach ($this->allocations as $allocation) {
            if ($allocation->pledge === $pledge) {
                return $allocation->units;
            }
        }

        return 0;
    }
}
