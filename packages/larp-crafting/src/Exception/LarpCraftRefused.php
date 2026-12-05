<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Exception;

use DomainException;
use Throwable;

/**
 * A move the game does not allow now: an unknown recipe or job, a character who may not craft it here, items missing,
 * too many crafts under way, a craft not ready yet or already ended.
 */
final class LarpCraftRefused extends DomainException implements LarpCraftingExceptionInterface
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self($reason, previous: $previous);
    }
}
