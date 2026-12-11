<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery\Internal;

use Tilttek\MurderMystery\Exception\InvalidMystery;

/**
 * @internal the checks the values of the library share
 */
final class Guard
{
    /**
     * The identifiers of tilttek/puzzle-builder, since a mystery becomes one of its scenarios: lower case, no "@",
     * never read by PHP as an integer key, and no "|", which separates the parts of an accusation.
     */
    private const string IDENTIFIER = '/\A[a-z](?:[a-z0-9_-]{0,62}[a-z0-9])?\z/';

    private function __construct()
    {
    }

    public static function identifier(string $value, string $what): string
    {
        if (1 !== preg_match(self::IDENTIFIER, $value)) {
            throw InvalidMystery::because(\sprintf('The identifier of %s is 1 to 64 lower-case letters, digits, inner "-" or "_", starting with a letter.', $what));
        }

        return $value;
    }

    /**
     * Valid UTF-8 without control characters, at most $maxBytes bytes, not blank; a text of several lines keeps its
     * line breaks and tabs.
     */
    public static function text(string $value, int $maxBytes, string $what, bool $lines = false): string
    {
        if (\strlen($value) > $maxBytes || 1 !== preg_match($lines ? '/\A[\P{Cc}\t\n\r]*\z/u' : '/\A\P{Cc}*\z/u', $value) || '' === trim($value)) {
            throw InvalidMystery::because(\sprintf('%s is UTF-8 text without control characters, %d bytes at most, not blank.', $what, $maxBytes));
        }

        return $value;
    }

    public static function range(int $value, int $min, int $max, string $what): int
    {
        if ($value < $min || $value > $max) {
            throw InvalidMystery::because(\sprintf('%s is between %d and %d.', $what, $min, $max));
        }

        return $value;
    }

    /**
     * @param array<array-key, string> $values
     */
    public static function unique(array $values, string $what): void
    {
        if (array_unique($values) !== $values) {
            throw InvalidMystery::because(\sprintf('%s name each one once.', $what));
        }
    }
}
