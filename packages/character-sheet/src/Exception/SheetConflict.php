<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Exception;

use RuntimeException;

/**
 * The sheet changed since it was read, or a new one has the identifier of a kept one: the change is not kept, and is
 * made again on what is read anew.
 */
final class SheetConflict extends RuntimeException implements CharacterSheetException
{
    public static function changed(string $id): self
    {
        return new self(\sprintf('The sheet %s changed since it was read.', $id));
    }
}
