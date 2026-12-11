<?php

declare(strict_types=1);

namespace Tilttek\InCharacterMail\Internal;

use Tilttek\InCharacterMail\Exception\InvalidMail;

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

    private function __construct()
    {
    }

    public static function identifier(string $value, string $what): string
    {
        if (1 !== preg_match(self::IDENTIFIER, $value)) {
            throw InvalidMail::because(\sprintf('The identifier of %s is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.', $what));
        }

        return $value;
    }

    /**
     * Valid UTF-8 without control characters, at most $maxBytes bytes, not blank. Line feeds pass only when $lines
     * allows them, for the texts written as paragraphs.
     */
    public static function text(string $value, int $maxBytes, string $what, bool $lines = false): string
    {
        $pattern = $lines ? '/\A[\P{Cc}\n]*\z/u' : '/\A\P{Cc}*\z/u';

        if (\strlen($value) > $maxBytes || 1 !== preg_match($pattern, $value) || '' === trim($value)) {
            throw InvalidMail::because(\sprintf('%s is UTF-8 text without control characters, %d bytes at most, not blank.', $what, $maxBytes));
        }

        return $value;
    }

    public static function range(int $value, int $min, int $max, string $what): int
    {
        if ($value < $min || $value > $max) {
            throw InvalidMail::because(\sprintf('%s is between %d and %d.', $what, $min, $max));
        }

        return $value;
    }

    /**
     * @param list<string> $values
     */
    public static function distinct(array $values, string $what): void
    {
        if (array_unique($values) !== $values) {
            throw InvalidMail::because(\sprintf('%s names each one once.', $what));
        }
    }
}
