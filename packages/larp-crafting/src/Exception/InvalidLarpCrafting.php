<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Exception;

use InvalidArgumentException;
use Throwable;

/**
 * A recipe, its rules, a skill, a key, a stored job or a card secret is out of its shape or its bounds.
 */
final class InvalidLarpCrafting extends InvalidArgumentException implements LarpCraftingExceptionInterface
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self($reason, previous: $previous);
    }
}
