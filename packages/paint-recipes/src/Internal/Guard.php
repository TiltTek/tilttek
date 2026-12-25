<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes\Internal;

use Normalizer;
use Tilttek\PaintRecipes\Exception\InvalidRecipe;

/**
 * @internal the checks the values of the library share
 */
final class Guard
{
    /**
     * The shape of the identifiers of tilttek/player-knowledge, so that a member or a recipe passes from one library
     * to the other unchanged, tilttek/minis-tracker included: no "@", never read by PHP as an integer key.
     */
    private const string IDENTIFIER = '/\A[A-Za-z][A-Za-z0-9_.:-]{0,127}\z/';

    /** Above the most a text shrinks once composed, 3.5 times: seven bytes for the two of "ΐ" typed as U+1FBE U+0308 U+0301. */
    private const int MOST_SHRINKING = 4;

    private function __construct()
    {
    }

    public static function identifier(string $value, string $what): string
    {
        if (1 !== preg_match(self::IDENTIFIER, $value)) {
            throw InvalidRecipe::because(\sprintf('The identifier of %s is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.', $what));
        }

        return $value;
    }

    /**
     * Valid UTF-8 without control characters, at most $maxBytes bytes once composed, not blank.
     */
    public static function text(string $value, int $maxBytes, string $what): string
    {
        return self::verbatim(self::composed($value, $maxBytes), $maxBytes, $what);
    }

    /**
     * The same, kept byte for byte: a location designates a file, whose name may be decomposed.
     */
    public static function verbatim(string $value, int $maxBytes, string $what): string
    {
        if (!self::holds('/\A\P{Cc}*\z/u', $value, $maxBytes)) {
            throw InvalidRecipe::because(\sprintf('%s is UTF-8 text without control characters, %d bytes at most, not blank.', $what, $maxBytes));
        }

        return $value;
    }

    /**
     * The same on one line or several, separated by "\n": a "\r\n", which a browser sends from a text area, becomes one.
     */
    public static function lines(string $value, int $maxBytes, string $what): string
    {
        $value = self::composed(str_replace("\r\n", "\n", $value), $maxBytes);

        if (!self::holds('/\A[\P{Cc}\n]*\z/u', $value, $maxBytes)) {
            throw InvalidRecipe::because(\sprintf('%s is UTF-8 text without control characters other than line breaks, %d bytes at most, not blank.', $what, $maxBytes));
        }

        return $value;
    }

    public static function range(int $value, int $min, int $max, string $what): int
    {
        if ($value < $min || $value > $max) {
            throw InvalidRecipe::because(\sprintf('%s is between %d and %d.', $what, $min, $max));
        }

        return $value;
    }

    /** The composed form of Unicode, or an empty text for what is not UTF-8. */
    public static function nfc(string $value): string
    {
        return (string) Normalizer::normalize($value);
    }

    /** Empty, so refused, when the value is not UTF-8 or too long to fit once composed. */
    private static function composed(string $value, int $maxBytes): string
    {
        // Bounded first: composing a long run of combining marks takes quadratic time.
        return \strlen($value) <= self::MOST_SHRINKING * $maxBytes ? self::nfc($value) : '';
    }

    /** mb_trim() comes last: it reads only the text the pattern found to be UTF-8. */
    private static function holds(string $pattern, string $value, int $maxBytes): bool
    {
        return \strlen($value) <= $maxBytes && 1 === preg_match($pattern, $value) && '' !== mb_trim($value, encoding: 'UTF-8');
    }
}
