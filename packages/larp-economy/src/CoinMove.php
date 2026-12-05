<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy;

use DateTimeImmutable;

/**
 * One line of a purse's statement: what came in (above zero) or went out (below zero), and from or to which account.
 */
final readonly class CoinMove
{
    public function __construct(
        public int $position,
        public string $key,
        public int $amount,
        public string $counterpart,
        public DateTimeImmutable $occurredAt,
        public ?string $cause,
    ) {
    }
}
