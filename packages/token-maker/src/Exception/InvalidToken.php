<?php

declare(strict_types=1);

namespace Tilttek\TokenMaker\Exception;

use InvalidArgumentException;

/**
 * A value the library refuses: a colour, a ring, a crop, a template, a size or a stored form out of its shape or its
 * bounds.
 */
final class InvalidToken extends InvalidArgumentException implements TokenMakerExceptionInterface
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }

    /**
     * A refusal of a stored form, with the place of the value refused.
     */
    public static function at(string $place, string $reason): self
    {
        return new self(\sprintf('%s: %s', $place, $reason));
    }

    /**
     * A text given by the caller, quoted and cut to 40 bytes, for a message.
     */
    public static function quote(string $value): string
    {
        $short = \strlen($value) > 40 ? substr($value, 0, 40).'…' : $value;

        return (string) json_encode($short, \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
