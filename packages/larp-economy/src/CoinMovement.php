<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy;

use DateTimeImmutable;

/**
 * A movement of coins written in the ledger, or found there under its key when the call is replayed: then `new` is
 * false and nothing was moved again.
 */
final readonly class CoinMovement
{
    public function __construct(
        public string $key,
        public string $from,
        public string $to,
        public int $amount,
        public int $position,
        public DateTimeImmutable $at,
        public bool $new,
    ) {
    }
}
