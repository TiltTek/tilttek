<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Event;

/**
 * A pledge was accepted for a need. It names identifiers only: read the pledge from where the application keeps it.
 */
final readonly class PledgeAccepted
{
    public function __construct(
        public string $need,
        public string $pledge,
    ) {
    }
}
