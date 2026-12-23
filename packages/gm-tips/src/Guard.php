<?php

declare(strict_types=1);

namespace Tilttek\GmTips;

use Tilttek\GmTips\Exception\InvalidTip;

/**
 * @internal the checks the values of the library share
 */
final class Guard
{
    /** Lowercase words joined by hyphens: safe in a URL, a CSS class and a translation key. */
    private const string SLUG = '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/';

    public const int MAX_SLUG_BYTES = 64;

    /** A title, an author: one line. */
    public const int MAX_LINE_BYTES = 255;

    /** A tip is read at the table in a glance: a paragraph or two. */
    public const int MAX_ADVICE_BYTES = 4_096;

    public const int MAX_URL_BYTES = 2_048;

    public static function slug(string $value, string $what): string
    {
        if (\strlen($value) > self::MAX_SLUG_BYTES || 1 !== preg_match(self::SLUG, $value)) {
            throw InvalidTip::because(\sprintf('%s is lowercase letters and digits joined by single hyphens, 1 to %d bytes.', $what, self::MAX_SLUG_BYTES));
        }

        return $value;
    }

    /**
     * @param array<array-key, string> $values
     *
     * @return list<string> the slugs, each once, in the order first given
     */
    public static function slugs(array $values, string $what): array
    {
        return array_values(array_unique(array_map(static fn (string $value): string => self::slug($value, $what), $values)));
    }

    public static function text(string $value, string $what, int $maxBytes): string
    {
        if ('' === trim($value) || \strlen($value) > $maxBytes || !mb_check_encoding($value, 'UTF-8')) {
            throw InvalidTip::because(\sprintf('%s is a UTF-8 text of 1 to %d bytes, not blank.', $what, $maxBytes));
        }

        return $value;
    }
}
