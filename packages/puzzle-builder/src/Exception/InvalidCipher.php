<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Exception;

use InvalidArgumentException;

/**
 * A text or a key a game cipher does not take: not UTF-8, too long, or a key out of its shape.
 */
final class InvalidCipher extends InvalidArgumentException implements PuzzleBuilderException
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
