<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Application\Exception;

use RuntimeException;
use Throwable;

/**
 * The application makes no sheet of the character. The message is shown on the page.
 */
final class TakingRefused extends RuntimeException
{
    public static function because(string $message, ?Throwable $previous = null): self
    {
        return new self($message, previous: $previous);
    }
}
