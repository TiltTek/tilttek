<?php

declare(strict_types=1);

namespace Tilttek\MinisTracker\Internal;

use Tilttek\MinisTracker\Exception\InvalidMiniature;

/**
 * @internal the checks the values of the library share
 */
final class Guard
{
    /**
     * The shape of the identifiers of tilttek/player-knowledge, so that a member, an army or a recipe passes from one
     * library to the other unchanged: no "@", never read by PHP as an integer key.
     */
    private const string IDENTIFIER = '/\A[A-Za-z][A-Za-z0-9_.:-]{0,127}\z/';

    private function __construct()
    {
    }

    public static function identifier(string $value, string $what): string
    {
        if (1 !== preg_match(self::IDENTIFIER, $value)) {
            throw InvalidMiniature::because(\sprintf('The identifier of %s is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.', $what));
        }

        return $value;
    }

    /**
     * Valid UTF-8 without control characters, at most $maxBytes bytes, not blank.
     */
    public static function text(string $value, int $maxBytes, string $what): string
    {
        if (\strlen($value) > $maxBytes || 1 !== preg_match('/\A\P{Cc}*\z/u', $value) || '' === trim($value)) {
            throw InvalidMiniature::because(\sprintf('%s is UTF-8 text without control characters, %d bytes at most, not blank.', $what, $maxBytes));
        }

        return $value;
    }

    public static function range(int $value, int $min, int $max, string $what): int
    {
        if ($value < $min || $value > $max) {
            throw InvalidMiniature::because(\sprintf('%s is between %d and %d.', $what, $min, $max));
        }

        return $value;
    }
}
