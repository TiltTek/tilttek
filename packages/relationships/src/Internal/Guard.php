<?php

declare(strict_types=1);

namespace Tilttek\Relationships\Internal;

use Tilttek\Relationships\Exception\InvalidRelationship;

/**
 * @internal the checks the values of the library share
 */
final class Guard
{
    /**
     * The shape of the identifiers of tilttek/player-knowledge, so that a campaign or a secret passes from one library to
     * the other unchanged: no "@", never read by PHP as an integer key.
     */
    private const string IDENTIFIER = '/\A[A-Za-z][A-Za-z0-9_.:-]{0,127}\z/';

    /** Lowercase words joined by hyphens: safe in a URL, a CSS class and a translation key. */
    private const string SLUG = '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/';

    /** A character that shows by itself: no space, no format or combining character, no blank letter of Hangul or braille. */
    private const string VISIBLE = '/[^\s\p{Z}\p{Cf}\p{M}\x{115F}\x{1160}\x{3164}\x{FFA0}\x{2800}]/u';

    public const int MAX_SLUG_BYTES = 64;

    /** A party or a link names at most this many secrets: two ends and a link stay under the 64 of a snapshot. */
    public const int MAX_SECRETS = 16;

    private function __construct()
    {
    }

    public static function identifier(string $value, string $what): string
    {
        if (1 !== preg_match(self::IDENTIFIER, $value)) {
            throw InvalidRelationship::because(\sprintf('The identifier of %s is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.', $what));
        }

        return $value;
    }

    public static function slug(string $value, string $what): string
    {
        if (\strlen($value) > self::MAX_SLUG_BYTES || 1 !== preg_match(self::SLUG, $value)) {
            throw InvalidRelationship::because(\sprintf('%s is lowercase letters and digits joined by single hyphens, 1 to %d bytes.', $what, self::MAX_SLUG_BYTES));
        }

        return $value;
    }

    public static function between(int $value, int $min, int $max, string $what): int
    {
        if ($value < $min || $value > $max) {
            throw InvalidRelationship::because(\sprintf('%s is %d to %d, not %d.', $what, $min, $max, $value));
        }

        return $value;
    }

    /**
     * Valid UTF-8 without control characters, at most $maxBytes bytes, and not blank unless $blank allows it: spaces
     * and invisible characters alone are blank.
     */
    public static function text(string $value, int $maxBytes, string $what, bool $blank = false): string
    {
        if (\strlen($value) > $maxBytes || 1 !== preg_match('/\A\P{Cc}*\z/u', $value) || (!$blank && 1 !== preg_match(self::VISIBLE, $value))) {
            throw InvalidRelationship::because(\sprintf('%s is UTF-8 text without control characters, %d bytes at most%s.', $what, $maxBytes, $blank ? '' : ', not blank'));
        }

        return $value;
    }

    /**
     * Identifiers of secrets, each once, in their order.
     *
     * @param list<string> $secrets
     *
     * @return list<string>
     */
    public static function secrets(array $secrets, string $what): array
    {
        if (\count($secrets) > self::MAX_SECRETS) {
            throw InvalidRelationship::because(\sprintf('%s names %d secrets at most.', $what, self::MAX_SECRETS));
        }

        foreach ($secrets as $secret) {
            self::identifier($secret, 'a secret');
        }

        return array_values(array_unique($secrets));
    }
}
