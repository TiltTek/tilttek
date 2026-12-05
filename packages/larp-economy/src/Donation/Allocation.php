<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Donation;

/**
 * The units a match takes from one pledge: whole lots, unless the pledge is divisible.
 */
final readonly class Allocation
{
    public function __construct(
        public string $pledge,
        public int $units,
    ) {
    }
}
