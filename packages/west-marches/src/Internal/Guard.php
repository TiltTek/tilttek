<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Internal;

use Tilttek\WestMarches\Exception\InvalidWestMarches;

/**
 * @internal the checks the values of the library share
 */
final class Guard
{
    /**
     * The shape of the identifiers of tilttek/player-knowledge, so that a campaign, a member or a character passes from
     * one library to the other unchanged: no "@", never read by PHP as an integer key.
     */
    private const string IDENTIFIER = '/\A[A-Za-z][A-Za-z0-9_.:-]{0,127}\z/';

    /**
     * Characters that show nothing without being a space or a format character: the combining grapheme joiner, the
     * Hangul fillers, the Khmer inherent vowels, the blank braille pattern and the variation selectors.
     */
    private const string INVISIBLE = '\x{034F}\x{115F}\x{1160}\x{17B4}\x{17B5}\x{180B}-\x{180F}\x{2800}\x{3164}\x{FE00}-\x{FE0F}\x{FFA0}\x{E0100}-\x{E01EF}';

    private function __construct()
    {
    }

    public static function identifier(string $value, string $what): string
    {
        if (1 !== preg_match(self::IDENTIFIER, $value)) {
            throw InvalidWestMarches::because(\sprintf('The identifier of %s is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.', $what));
        }

        return $value;
    }

    /**
     * Valid UTF-8 without control characters, at most $maxBytes bytes, and not blank unless $blank allows it: spaces
     * and invisible characters alone are blank. Line feeds pass only when $lines allows them, for the texts written as
     * paragraphs; there a "\r\n", which a browser sends from a text area, becomes "\n".
     */
    public static function text(string $value, int $maxBytes, string $what, bool $blank = false, bool $lines = false): string
    {
        $value = $lines ? str_replace("\r\n", "\n", $value) : $value;
        $pattern = $lines ? '/\A[\P{Cc}\n]*\z/u' : '/\A\P{Cc}*\z/u';

        if (\strlen($value) > $maxBytes || 1 !== preg_match($pattern, $value) || (!$blank && 1 !== preg_match('/[^\s\p{Z}\p{Cf}'.self::INVISIBLE.']/u', $value))) {
            throw InvalidWestMarches::because(\sprintf('%s is UTF-8 text without control characters, %d bytes at most%s.', $what, $maxBytes, $blank ? '' : ', not blank'));
        }

        return $value;
    }

    public static function range(int $value, int $min, int $max, string $what): int
    {
        if ($value < $min || $value > $max) {
            throw InvalidWestMarches::because(\sprintf('%s is between %d and %d.', $what, $min, $max));
        }

        return $value;
    }
}
