<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Exception;

use InvalidArgumentException;

/**
 * A value of an ending, of its frozen sheet or of a call is out of its shape or its bounds.
 */
final class InvalidEnding extends InvalidArgumentException implements CharacterRetirementExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
