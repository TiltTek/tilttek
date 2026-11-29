<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Exception;

use DomainException;

/**
 * The change is well formed but not allowed on the sheet as it is: a value beyond what its system allows, more charges
 * spent than are left, an item or a campaign taken or unknown.
 */
final class SheetRefused extends DomainException implements CharacterSheetException
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
