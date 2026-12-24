<?php

declare(strict_types=1);

namespace Tilttek\Polyglot\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: an empty identifier or name, a proficiency out of 0 to 100, a text that is not UTF-8
 * or too long, a written message without a script, a translation in another medium.
 */
final class InvalidLanguage extends InvalidArgumentException implements PolyglotExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
