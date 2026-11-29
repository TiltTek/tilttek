<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Exception;

use InvalidArgumentException;

/**
 * A value of a sheet, of an item, of the rules or of a call is out of its shape or its bounds.
 */
final class InvalidSheet extends InvalidArgumentException implements CharacterSheetException
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
