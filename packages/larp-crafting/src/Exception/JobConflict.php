<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting\Exception;

use RuntimeException;

/**
 * Another request changed the craft first: read it again and retry.
 */
final class JobConflict extends RuntimeException implements LarpCraftingExceptionInterface
{
    public static function at(string $key, int $expected, int $stored): self
    {
        return new self(\sprintf('The craft "%s" is at version %d, not %d.', $key, $stored, $expected));
    }
}
