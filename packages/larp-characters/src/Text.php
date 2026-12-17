<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;

/**
 * The checks of the identifiers, titles and texts of the library.
 *
 * @internal
 */
final class Text
{
    private function __construct()
    {
    }

    /**
     * @throws InvalidLarpCharacters when the value is not 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter
     *                               or a digit
     */
    public static function identifier(string $value, string $what): string
    {
        if (1 !== preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/D', $value)) {
            throw InvalidLarpCharacters::because(\sprintf('%s is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; "%s" is not.', $what, self::shown($value)));
        }

        return $value;
    }

    /**
     * A title, a label, an option or a name: one line of UTF-8, not blank, of at most `$max` characters.
     *
     * @throws InvalidLarpCharacters when the value is blank, longer than `$max` characters, on several lines or not
     *                               UTF-8
     */
    public static function line(string $value, string $what, int $max = 200): string
    {
        if (!self::isLine($value, $max)) {
            throw InvalidLarpCharacters::because(\sprintf('%s is one line of 1 to %d characters, not blank.', $what, $max));
        }

        return $value;
    }

    /**
     * One line of UTF-8, not blank, of at most `$max` characters.
     */
    public static function isLine(string $value, int $max): bool
    {
        return self::isText($value, $max) && 1 !== preg_match('/[\r\n]/', $value);
    }

    /**
     * A text of UTF-8, perhaps on several lines, not blank, of at most `$max` characters.
     */
    public static function isText(string $value, int $max): bool
    {
        return mb_check_encoding($value, 'UTF-8') && '' !== trim($value) && mb_strlen($value) <= $max;
    }

    /**
     * A value shown in a message: cut to 80 characters, and replaced when it is not UTF-8.
     */
    public static function shown(string $value): string
    {
        return mb_check_encoding($value, 'UTF-8') ? mb_strimwidth($value, 0, 80, '…') : '(not UTF-8)';
    }
}
