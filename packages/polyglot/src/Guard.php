<?php

declare(strict_types=1);

namespace Tilttek\Polyglot;

use Tilttek\Polyglot\Exception\InvalidLanguage;

/**
 * @internal the checks the values of the library share
 */
final class Guard
{
    /** Long enough for a letter or a scroll, short enough to render in one request. */
    public const int MAX_TEXT_BYTES = 65_536;

    /** An identifier or a name: a line of a character sheet. */
    public const int MAX_NAME_BYTES = 255;

    public static function name(string $value, string $what): string
    {
        if ('' === trim($value) || \strlen($value) > self::MAX_NAME_BYTES || !mb_check_encoding($value, 'UTF-8')) {
            throw InvalidLanguage::because(\sprintf('%s is a UTF-8 text of 1 to %d bytes, not blank.', $what, self::MAX_NAME_BYTES));
        }

        return $value;
    }

    public static function text(string $value, string $what): string
    {
        if (\strlen($value) > self::MAX_TEXT_BYTES || !mb_check_encoding($value, 'UTF-8')) {
            throw InvalidLanguage::because(\sprintf('%s is a UTF-8 text of at most %d bytes.', $what, self::MAX_TEXT_BYTES));
        }

        return $value;
    }
}
