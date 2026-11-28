<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Internal;

use Tilttek\HomebrewHub\Exception\InvalidHomebrew;

/**
 * The shape of the text the library keeps: valid UTF-8, without control characters nor the characters that reorder
 * the text shown, its length counted in code points.
 *
 * @internal
 */
final class Text
{
    /** The control characters but the tab and the line feed, and the bidirectional embeddings, overrides and isolates. */
    private const string FORBIDDEN = '/[\x{0}-\x{8}\x{B}-\x{1F}\x{7F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u';

    private function __construct()
    {
    }

    /**
     * One line of text, trimmed.
     *
     * @param string $what "the title of a homebrew"...
     *
     * @throws InvalidHomebrew when the text is not valid UTF-8, holds a control character or a line break, is empty or
     *                         too long
     */
    public static function line(string $value, int $max, string $what): string
    {
        $line = trim(self::checked($value, $what), " \t");
        if (str_contains($line, "\n")) {
            throw InvalidHomebrew::because(\sprintf('%s is one line.', ucfirst($what)));
        }

        return self::bounded($line, $max, $what);
    }

    /**
     * Lines of text, their breaks made line feeds, each line without trailing blanks, the blank lines around them
     * removed; null for a text that is empty once trimmed.
     *
     * @param string $what "the summary of a homebrew"...
     *
     * @throws InvalidHomebrew when the text is not valid UTF-8, holds a control character, is too long or of too many
     *                         lines
     */
    public static function optionalBlock(?string $value, int $max, int $maxLines, string $what): ?string
    {
        if (null === $value) {
            return null;
        }

        $lines = array_map(rtrim(...), explode("\n", self::checked($value, $what)));
        $block = trim(implode("\n", $lines), "\n \t");
        if ('' === $block) {
            return null;
        }

        if (substr_count($block, "\n") >= $maxLines) {
            throw InvalidHomebrew::because(\sprintf('%s is %d lines at most.', ucfirst($what), $maxLines));
        }

        return self::bounded($block, $max, $what);
    }

    private static function checked(string $value, string $what): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        if (1 !== preg_match('//u', $value)) {
            throw InvalidHomebrew::because(\sprintf('%s is not valid UTF-8.', ucfirst($what)));
        }

        if (1 === preg_match(self::FORBIDDEN, $value)) {
            throw InvalidHomebrew::because(\sprintf('%s holds a control character.', ucfirst($what)));
        }

        return $value;
    }

    private static function bounded(string $value, int $max, string $what): string
    {
        if ('' === $value) {
            throw InvalidHomebrew::because(\sprintf('%s is empty.', ucfirst($what)));
        }

        if (preg_match_all('/./su', $value) > $max) {
            throw InvalidHomebrew::because(\sprintf('%s is %d characters at most.', ucfirst($what), $max));
        }

        return $value;
    }
}
