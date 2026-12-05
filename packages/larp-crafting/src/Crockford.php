<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting;

/**
 * The first 60 bits of a digest in 12 characters of Crockford's base 32: digits and capitals without I, L, O nor U,
 * read aloud and typed back without confusion.
 *
 * @internal
 */
final class Crockford
{
    public const string ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    /** The characters of a code or a serial number: 60 bits. */
    public const int LENGTH = 12;

    public static function encode(string $digest): string
    {
        $bits = '';

        foreach (str_split($digest) as $byte) {
            $bits .= \sprintf('%08b', \ord($byte[0]));
        }

        $text = '';

        foreach (str_split(substr($bits, 0, self::LENGTH * 5), 5) as $chunk) {
            $text .= self::ALPHABET[\intval($chunk, 2)];
        }

        return $text;
    }

    /**
     * The text as typed back: capitals, without spaces nor hyphens, I and L read 1, O read 0; null when it is not 12
     * characters of the alphabet then.
     */
    public static function normalize(string $text): ?string
    {
        $text = strtr(strtoupper(str_replace([' ', '-'], '', $text)), ['I' => '1', 'L' => '1', 'O' => '0']);

        return 1 === preg_match('/^[0-9A-HJKMNP-TV-Z]{12}\z/', $text) ? $text : null;
    }
}
