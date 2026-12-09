<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress;

use DateTimeImmutable;
use DateTimeZone;
use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;

/**
 * The checks of the identifiers, the lines and the texts of the library, and its instants kept in UTC.
 *
 * @internal
 */
final class Text
{
    private function __construct()
    {
    }

    /**
     * @throws InvalidCosplayProgress when the value is not 1 to 64 ASCII letters, digits, ".", "_" or "-", from a
     *                                letter or a digit
     */
    public static function identifier(string $value, string $what): string
    {
        if (1 !== preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/D', $value)) {
            throw InvalidCosplayProgress::because(\sprintf('%s is 1 to 64 ASCII letters, digits, ".", "_" or "-", from a letter or a digit; "%s" is not.', $what, self::shown($value)));
        }

        return $value;
    }

    /**
     * One line of UTF-8, not blank, of at most `$max` characters.
     *
     * @throws InvalidCosplayProgress when the value is blank, too long, on several lines or not UTF-8
     */
    public static function line(string $value, string $what, int $max): string
    {
        $refusal = \sprintf('%s is one line of 1 to %d characters, not blank.', $what, $max);

        if (1 === preg_match('/[\r\n]/', $value)) {
            throw InvalidCosplayProgress::because($refusal);
        }

        return self::checked($value, $refusal, $max);
    }

    /**
     * A text of UTF-8, on as many lines as it needs, not blank, of at most `$max` characters.
     *
     * @throws InvalidCosplayProgress when the value is blank, too long or not UTF-8
     */
    public static function text(string $value, string $what, int $max): string
    {
        return self::checked($value, \sprintf('%s is a text of 1 to %d characters, not blank.', $what, $max), $max);
    }

    /**
     * A value shown in a message: cut to 80 characters, and replaced when it is not UTF-8.
     */
    public static function shown(string $value): string
    {
        return mb_check_encoding($value, 'UTF-8') ? mb_strimwidth($value, 0, 80, '…') : '(not UTF-8)';
    }

    /**
     * The same instant, in UTC.
     */
    public static function utc(DateTimeImmutable $instant): DateTimeImmutable
    {
        return $instant->setTimezone(new DateTimeZone('UTC'));
    }

    /**
     * @throws InvalidCosplayProgress when the value is blank, longer than `$max` characters or not UTF-8
     */
    private static function checked(string $value, string $refusal, int $max): string
    {
        if (!mb_check_encoding($value, 'UTF-8') || '' === trim($value) || mb_strlen($value) > $max) {
            throw InvalidCosplayProgress::because($refusal);
        }

        return $value;
    }
}
