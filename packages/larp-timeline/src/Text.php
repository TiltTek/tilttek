<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;

/**
 * The checks of the identifiers, keys and titles of the library.
 *
 * @internal
 */
final class Text
{
    private function __construct()
    {
    }

    /**
     * @throws InvalidLarpTimeline when the value is not 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or
     *                             a digit
     */
    public static function identifier(string $value, string $what): string
    {
        if (1 !== preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/D', $value)) {
            throw InvalidLarpTimeline::because(\sprintf('%s is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; "%s" is not.', $what, self::shown($value)));
        }

        return $value;
    }

    /**
     * An audience key: an identifier that may also hold ":", as in "faction:north".
     *
     * @throws InvalidLarpTimeline when the value is not 1 to 64 ASCII letters, digits, ".", "_", "-" or ":", from a
     *                             letter or a digit
     */
    public static function key(string $value): string
    {
        if (1 !== preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,63}$/D', $value)) {
            throw InvalidLarpTimeline::because(\sprintf('An audience key is 1 to 64 ASCII letters, digits, ".", "_", "-" or ":", from a letter or a digit; "%s" is not.', self::shown($value)));
        }

        return $value;
    }

    /**
     * @throws InvalidLarpTimeline when the title is blank, longer than 200 characters or not UTF-8
     */
    public static function title(string $value): string
    {
        if (!mb_check_encoding($value, 'UTF-8') || '' === trim($value) || mb_strlen($value) > 200) {
            throw InvalidLarpTimeline::because('A title is a text of 1 to 200 characters, not blank.');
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
