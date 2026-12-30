<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Application\Exception;

use RuntimeException;
use Throwable;

/**
 * The creation rules of the configuration cannot be read; the message starts with the file.
 */
final class RulesNotLoaded extends RuntimeException
{
    public static function at(string $path, string $reason, ?Throwable $previous = null): self
    {
        return new self(\sprintf('%s: %s', $path, $reason), previous: $previous);
    }
}
