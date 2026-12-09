<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest;

use Tilttek\CosplayContest\Exception\InvalidCosplayContest;

/**
 * The checks of the identifiers and the lines of the library.
 *
 * @internal
 */
final class Text
{
    private function __construct()
    {
    }

    /**
     * @throws InvalidCosplayContest when the value is not 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter
     *                               or a digit
     */
    public static function identifier(string $value, string $what): string
    {
        if (1 !== preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/D', $value)) {
            throw InvalidCosplayContest::because(\sprintf('%s is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; "%s" is not.', $what, self::shown($value)));
        }

        return $value;
    }

    /**
     * One line of UTF-8, not blank, of at most `$max` characters.
     *
     * @throws InvalidCosplayContest when the value is blank, too long, on several lines or not UTF-8
     */
    public static function line(string $value, string $what, int $max): string
    {
        if (!mb_check_encoding($value, 'UTF-8') || '' === trim($value) || mb_strlen($value) > $max || 1 === preg_match('/[\r\n]/', $value)) {
            throw InvalidCosplayContest::because(\sprintf('%s is one line of 1 to %d characters, not blank.', $what, $max));
        }

        return $value;
    }

    /**
     * A value shown in a message: cut to 80 characters, and replaced when it is not UTF-8.
     */
    public static function shown(string $value): string
    {
        return mb_check_encoding($value, 'UTF-8') ? mb_strimwidth($value, 0, 80, '…') : '(not UTF-8)';
    }
}
