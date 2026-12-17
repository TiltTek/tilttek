<?php

declare(strict_types=1);

namespace Tilttek\Soundboard;

use Tilttek\Soundboard\Exception\InvalidSound;

/**
 * The checks shared by the names, keys and sources of the library.
 *
 * @internal
 */
final class Text
{
    /**
     * @throws InvalidSound when the text is not valid UTF-8, holds a control character or is not 1 to $max characters
     */
    public static function line(string $value, string $what, int $max): string
    {
        if (1 !== preg_match('/\A[^\p{Cc}]{1,'.$max.'}\z/u', $value)) {
            throw InvalidSound::because(\sprintf('%s is 1 to %d characters on one line, not %s.', $what, $max, InvalidSound::quote($value)));
        }

        return $value;
    }

    /**
     * @throws InvalidSound when the key is not 1 to 64 lowercase letters, digits and inner hyphens
     */
    public static function key(string $value, string $what): string
    {
        if (1 !== preg_match('/\A[a-z0-9](?:[a-z0-9-]{0,62}[a-z0-9])?\z/', $value)) {
            throw InvalidSound::because(\sprintf('%s is 1 to 64 lowercase letters, digits and inner hyphens, not %s.', $what, InvalidSound::quote($value)));
        }

        return $value;
    }
}
