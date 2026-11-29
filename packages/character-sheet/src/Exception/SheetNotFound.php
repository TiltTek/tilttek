<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Exception;

use RuntimeException;

/**
 * No sheet has the identifier, or no rules are known for its system.
 */
final class SheetNotFound extends RuntimeException implements CharacterSheetException
{
    public static function sheet(string $id): self
    {
        return new self(\sprintf('No sheet has the identifier %s.', $id));
    }

    public static function rules(string $system): self
    {
        return new self(\sprintf('No sheet rules are known for the system %s.', $system));
    }
}
