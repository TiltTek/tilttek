<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Exception;

use RuntimeException;

/**
 * What is kept changed since it was read — an ending saved at another version, a character ended by another request
 * —: nothing is kept, and the call is made again on what is read anew.
 */
final class EndingConflict extends RuntimeException implements CharacterRetirementExceptionInterface
{
    public static function ending(string $id): self
    {
        return new self(\sprintf('The ending %s changed since it was read.', $id));
    }

    public static function sheet(string $sheet): self
    {
        return new self(\sprintf('The character of the sheet %s already ended and has not come back.', $sheet));
    }
}
