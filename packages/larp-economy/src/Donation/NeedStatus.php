<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Donation;

/**
 * Where a need stands: the units promised by accepted pledges, those already received, what remains, and the offered
 * pledges that would make the rest exactly, when some do.
 */
final readonly class NeedStatus
{
    public int $remaining;

    public function __construct(
        public Need $need,
        public int $promised,
        public int $received,
        public ?LotMatch $suggestion,
    ) {
        $this->remaining = max(0, $need->quantity - $promised);
    }

    /**
     * Whether pledges are still accepted for the need: it is not closed and some units remain.
     */
    public function isOpen(): bool
    {
        return !$this->need->closed && $this->remaining > 0;
    }
}
