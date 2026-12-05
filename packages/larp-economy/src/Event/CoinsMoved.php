<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Event;

/**
 * Coins were struck, paid or withdrawn, once: a replayed call dispatches nothing. It names identifiers only: read the
 * movement from the ledger.
 */
final readonly class CoinsMoved
{
    public function __construct(
        public string $key,
        public string $from,
        public string $to,
    ) {
    }
}
