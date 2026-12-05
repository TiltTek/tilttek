<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Exception;

use RuntimeException;
use Throwable;

/**
 * A payment or a withdrawal larger than the purse it comes from: a purse never goes below zero.
 */
final class InsufficientCoins extends RuntimeException implements LarpEconomyExceptionInterface
{
    public static function in(string $holder, int $amount, Throwable $previous): self
    {
        return new self(\sprintf('The purse of "%s" does not hold %d; nothing was moved.', $holder, $amount), previous: $previous);
    }
}
