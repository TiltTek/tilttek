<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Exception;

use RuntimeException;

/**
 * No ending has the identifier.
 */
final class EndingNotFound extends RuntimeException implements CharacterRetirementExceptionInterface
{
    public static function ending(string $id): self
    {
        return new self(\sprintf('No ending has the identifier %s.', $id));
    }
}
