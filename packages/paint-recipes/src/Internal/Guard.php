<?php

declare(strict_types=1);

namespace Tilttek\PaintRecipes\Internal;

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
     * Valid UTF-8 without control characters, at most $maxBytes bytes, not blank.
     */
    public static function text(string $value, int $maxBytes, string $what): string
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
        $value = str_replace("\r\n", "\n", $value);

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

    /** mb_trim() comes last: it reads only the text the pattern found to be UTF-8. */
    private static function holds(string $pattern, string $value, int $maxBytes): bool
    {
        return \strlen($value) <= $maxBytes && 1 === preg_match($pattern, $value) && '' !== mb_trim($value, encoding: 'UTF-8');
    }
}
