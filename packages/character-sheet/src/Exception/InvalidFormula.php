<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Exception;

use InvalidArgumentException;

/**
 * A formula cannot be read, names what the rules do not hold, depends on itself, or cannot be computed: it divides by
 * zero, or a value leaves the bounds of a sheet.
 */
final class InvalidFormula extends InvalidArgumentException implements CharacterSheetException
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
