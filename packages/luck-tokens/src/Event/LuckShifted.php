<?php

declare(strict_types=1);

namespace Tilttek\LuckTokens\Event;

use Tilttek\LuckTokens\Ledger\LedgerEntry;

/**
 * A roll counted by the evolving luck of a kind of token, whether it changed the balance or not; the entry's `luck`
 * says by which rule and in which zone. Dispatched once the entry is in the ledger, never for an operation sent again.
 */
final readonly class LuckShifted
{
    public function __construct(
        public LedgerEntry $entry,
    ) {
    }

    /**
     * The change made to the balance: negative, zero or positive.
     */
    public function change(): int
    {
        return $this->entry->change;
    }
}
