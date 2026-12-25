<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign\Internal;

use Tilttek\LegacyCampaign\Exception\InvalidLegacyCampaign;
use Tilttek\LegacyCampaign\LegacyCampaign;

/**
 * @internal the checks the values of the library share
 */
final class Guard
{
    /**
     * The shape of the identifiers of tilttek/player-knowledge, so that a campaign, a member or a session passes from one
     * library to the other unchanged: no "@", never read by PHP as an integer key.
     */
    private const string IDENTIFIER = '/\A[A-Za-z][A-Za-z0-9_.:-]{0,127}\z/';

    /** Lowercase words joined by hyphens: safe in a URL, a CSS class and a translation key. */
    private const string SLUG = '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/';

    /** A character that shows by itself: no space, no format or combining character, no blank letter of Hangul or braille. */
    private const string VISIBLE = '/[^\s\p{Z}\p{Cf}\p{M}\x{115F}\x{1160}\x{3164}\x{FFA0}\x{2800}]/u';

    public const int MAX_SLUG_BYTES = 64;

    private function __construct()
    {
    }

    public static function identifier(string $value, string $what): string
    {
        if (1 !== preg_match(self::IDENTIFIER, $value)) {
            throw InvalidLegacyCampaign::because(\sprintf('The identifier of %s is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.', $what));
        }

        return $value;
    }

    public static function slug(string $value, string $what): string
    {
        if (\strlen($value) > self::MAX_SLUG_BYTES || 1 !== preg_match(self::SLUG, $value)) {
            throw InvalidLegacyCampaign::because(\sprintf('%s is lowercase letters and digits joined by single hyphens, 1 to %d bytes.', $what, self::MAX_SLUG_BYTES));
        }

        return $value;
    }

    public static function week(int $value): int
    {
        if ($value < 1 || $value > LegacyCampaign::MAX_WEEKS) {
            throw InvalidLegacyCampaign::because(\sprintf('A week of the calendar is numbered from 1 to %d.', LegacyCampaign::MAX_WEEKS));
        }

        return $value;
    }

    /**
     * Valid UTF-8 without control characters, at most $maxBytes bytes, and not blank unless $blank allows it: spaces
     * and invisible characters alone are blank. Line feeds pass only when $lines allows them, for the content of an
     * envelope; there a "\r\n", which a browser sends from a text area, becomes "\n".
     */
    public static function text(string $value, int $maxBytes, string $what, bool $blank = false, bool $lines = false): string
    {
        $value = $lines ? str_replace("\r\n", "\n", $value) : $value;
        $pattern = $lines ? '/\A[\P{Cc}\n]*\z/u' : '/\A\P{Cc}*\z/u';

        if (\strlen($value) > $maxBytes || 1 !== preg_match($pattern, $value) || (!$blank && 1 !== preg_match(self::VISIBLE, $value))) {
            throw InvalidLegacyCampaign::because(\sprintf('%s is UTF-8 text without control characters, %d bytes at most%s.', $what, $maxBytes, $blank ? '' : ', not blank'));
        }

        return $value;
    }

    /**
     * Identifiers of elements, each once, in their order.
     *
     * @param list<string> $elements
     *
     * @return list<string>
     */
    public static function elements(array $elements, int $max, string $what): array
    {
        if (\count($elements) > $max) {
            throw InvalidLegacyCampaign::because(\sprintf('%s names %d elements at most.', $what, $max));
        }

        foreach ($elements as $element) {
            self::identifier($element, 'an element');
        }

        return array_values(array_unique($elements));
    }
}
