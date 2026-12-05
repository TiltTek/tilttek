<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Exception;

use RuntimeException;
use Throwable;

/**
 * A key already written for another movement of coins: the same key replays the same movement, never another one.
 */
final class CoinMovementConflict extends RuntimeException implements LarpEconomyExceptionInterface
{
    public static function on(string $key, Throwable $previous): self
    {
        return new self(\sprintf('The key "%s" is already written for another movement of coins.', $key), previous: $previous);
    }
}
