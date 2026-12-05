<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Donation;

/**
 * A pledge received and the points its donor earned: `new` is false when they were granted by an earlier call.
 */
final readonly class Receipt
{
    public function __construct(
        public Pledge $pledge,
        public int $points,
        public bool $new,
    ) {
    }
}
