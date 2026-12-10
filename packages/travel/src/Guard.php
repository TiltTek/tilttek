<?php

declare(strict_types=1);

namespace Tilttek\Travel;

use Tilttek\Travel\Exception\InvalidTravel;

/**
 * @internal the checks the values of the library share
 */
final class Guard
{
    /** Lowercase words joined by hyphens: safe in a URL, a CSS class and a translation key. */
    private const string SLUG = '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/';

    public const int MAX_SLUG_BYTES = 64;

    public static function slug(string $value, string $what): string
    {
        if (\strlen($value) > self::MAX_SLUG_BYTES || 1 !== preg_match(self::SLUG, $value)) {
            throw InvalidTravel::because(\sprintf('%s is lowercase letters and digits joined by single hyphens, 1 to %d bytes.', $what, self::MAX_SLUG_BYTES));
        }

        return $value;
    }

    public static function between(int $value, int $min, int $max, string $what): int
    {
        if ($value < $min || $value > $max) {
            throw InvalidTravel::because(\sprintf('%s is %d to %d, not %d.', $what, $min, $max, $value));
        }

        return $value;
    }
}
