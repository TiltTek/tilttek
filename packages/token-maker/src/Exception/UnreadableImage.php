<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker\Exception;

use RuntimeException;
use Throwable;

/**
 * An image the library does not read: empty, too heavy, too large, not a PNG, JPEG, GIF or WebP, or damaged.
 */
final class UnreadableImage extends RuntimeException implements TokenMakerExceptionInterface
{
    public static function because(string $reason, ?Throwable $previous = null): self
    {
        return new self($reason, 0, $previous);
    }
}
