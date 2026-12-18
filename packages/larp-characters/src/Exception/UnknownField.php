<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Exception;

use OutOfBoundsException;

/**
 * A field asked of a template by a key it does not declare.
 */
final class UnknownField extends OutOfBoundsException implements LarpCharactersExceptionInterface
{
    public static function named(string $game, string $key): self
    {
        return new self(\sprintf('The sheet template of "%s" declares no field "%s".', $game, $key));
    }
}
