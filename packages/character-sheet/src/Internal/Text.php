<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Internal;

use Tilttek\CharacterSheet\Exception\InvalidSheet;

/**
 * The shape of the texts a sheet holds: names, keys and the text values of campaign fields.
 *
 * @internal
 */
final class Text
{
    /** The longest name — of a character, of an item —, in characters. */
    public const int MAX_NAME = 120;

    /** The longest text value of a campaign field, in characters. */
    public const int MAX_FIELD_TEXT = 2_000;

    /** A key a formula can name: a lowercase letter or "_", then lowercase letters, digits or "_", 64 at most. */
    private const string KEY = '/^[a-z_][a-z0-9_]{0,63}$/D';

    /** A name: 1 to 120 characters, none of them a control, format or unassigned character. */
    private const string NAME = '/^[^\p{C}]{1,120}$/uD';

    /** A field text: up to 2 000 characters, line breaks allowed, no other control character. */
    private const string FIELD = '/^(?:[^\p{C}]|\n){0,2000}$/uD';

    private function __construct()
    {
    }

    /**
     * @param string $what "a stat", "a field", "a derived value"
     *
     * @throws InvalidSheet when the value is not a key
     */
    public static function key(string $value, string $what): string
    {
        if (1 !== preg_match(self::KEY, $value)) {
            throw InvalidSheet::because(\sprintf('The key of %s "%s" is 1 to 64 lowercase letters, digits or "_", not starting with a digit.', $what, $value));
        }

        return $value;
    }

    /**
     * @param string $what "The name of a character", "The name of an item"
     *
     * @throws InvalidSheet when the value is empty, too long, holds a control character or surrounding spaces
     */
    public static function name(string $value, string $what): string
    {
        if (1 !== preg_match(self::NAME, $value) || trim($value) !== $value) {
            throw InvalidSheet::because(\sprintf('%s is 1 to %d characters, without control characters or surrounding spaces.', $what, self::MAX_NAME));
        }

        return $value;
    }

    /**
     * @throws InvalidSheet when the value is too long or holds a control character other than a line break
     */
    public static function field(string $value, string $what): string
    {
        if (1 !== preg_match(self::FIELD, $value)) {
            throw InvalidSheet::because(\sprintf('%s is up to %d characters, without control characters other than line breaks.', $what, self::MAX_FIELD_TEXT));
        }

        return $value;
    }
}
