<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook\Internal;

use Tilttek\PlayerHandbook\Exception\InvalidHandbook;

/**
 * @internal the checks the values of the library share
 */
final class Guard
{
    /**
     * The shape of the identifiers of tilttek/player-knowledge, so that a campaign, a player or a page passes from one
     * library to the other unchanged: no "@", never read by PHP as an integer key.
     */
    private const string IDENTIFIER = '/\A[A-Za-z][A-Za-z0-9_.:-]{0,127}\z/';

    /**
     * Control characters are refused, and so are the bidirectional embeddings, overrides and isolates (U+202A to
     * U+202E, U+2066 to U+2069): they reorder what a player reads without showing themselves (CVE-2021-42574).
     */
    private const string LINE = '/\A[^\x{0}-\x{1F}\x{7F}-\x{9F}\x{202A}-\x{202E}\x{2066}-\x{2069}]*\z/u';

    /** As LINE, with line feeds and tabs. */
    private const string TEXT = '/\A[^\x{0}-\x{8}\x{B}-\x{1F}\x{7F}-\x{9F}\x{202A}-\x{202E}\x{2066}-\x{2069}]*\z/u';

    private function __construct()
    {
    }

    public static function identifier(string $value, string $what): string
    {
        if (1 !== preg_match(self::IDENTIFIER, $value)) {
            throw InvalidHandbook::because(\sprintf('The identifier of %s is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.', $what));
        }

        return $value;
    }

    public static function line(string $value, int $maxBytes, string $what): string
    {
        if (\strlen($value) > $maxBytes || 1 !== preg_match(self::LINE, $value) || '' === trim($value)) {
            throw InvalidHandbook::because(\sprintf('%s is one line of UTF-8 text, %d bytes at most, not blank, without control or bidirectional characters.', $what, $maxBytes));
        }

        return $value;
    }

    public static function text(string $value, int $maxBytes, string $what): string
    {
        if (\strlen($value) > $maxBytes || 1 !== preg_match(self::TEXT, $value) || '' === trim($value)) {
            throw InvalidHandbook::because(\sprintf('%s is UTF-8 text, %d bytes at most, not blank, without control characters but line feeds and tabs, nor bidirectional ones.', $what, $maxBytes));
        }

        return $value;
    }

    public static function range(int $value, int $min, int $max, string $what): int
    {
        if ($value < $min || $value > $max) {
            throw InvalidHandbook::because(\sprintf('%s is between %d and %d.', $what, $min, $max));
        }

        return $value;
    }
}
