<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Internal;

use Tilttek\CharacterRetirement\Exception\InvalidEnding;

/**
 * The shape of the texts an ending holds: names, keys, the cause, the epitaph and the text values of campaign fields.
 *
 * @internal
 */
final class Text
{
    /** The longest name — of a character, of an item, of a system —, in characters. */
    public const int MAX_NAME = 120;

    /** The longest text value of a campaign field, in characters. */
    public const int MAX_FIELD_TEXT = 2_000;

    /** A key: a lowercase letter or "_", then lowercase letters, digits or "_", 64 at most. */
    private const string KEY = '/^[a-z_][a-z0-9_]{0,63}$/D';

    /** A name: 1 to 120 characters, none of them a control, format or unassigned character. */
    private const string NAME = '/^[^\p{C}]{1,120}$/uD';

    private function __construct()
    {
    }

    /**
     * @param string $what "an attribute", "a field", "a derived value", "a pool"
     *
     * @throws InvalidEnding when the value is not a key
     */
    public static function key(string $value, string $what): string
    {
        if (1 !== preg_match(self::KEY, $value)) {
            throw InvalidEnding::because(\sprintf('The key of %s is 1 to 64 lowercase letters, digits or "_", not starting with a digit.', $what));
        }

        return $value;
    }

    /**
     * @param string $what "The name of a character", "The name of an item"
     *
     * @throws InvalidEnding when the value is empty, too long, holds a control character or surrounding spaces
     */
    public static function name(string $value, string $what): string
    {
        if (1 !== preg_match(self::NAME, $value) || trim($value) !== $value) {
            throw InvalidEnding::because(\sprintf('%s is 1 to %d characters, without control characters or surrounding spaces.', $what, self::MAX_NAME));
        }

        return $value;
    }

    /**
     * The text value of a campaign field, as `tilttek/character-sheet` keeps it: up to 2 000 characters, line breaks
     * allowed, no other control character.
     *
     * @throws InvalidEnding when the value is too long or holds a control character other than a line break
     */
    public static function field(string $value): string
    {
        if (1 !== preg_match('/^(?:[^\p{C}]|\n){0,'.self::MAX_FIELD_TEXT.'}$/uD', $value)) {
            throw InvalidEnding::because(\sprintf('The text of a field is up to %d characters, without control characters other than line breaks.', self::MAX_FIELD_TEXT));
        }

        return $value;
    }

    /**
     * A text written by a person — a cause, an epitaph —: 1 to the given number of characters, line breaks
     * allowed, no other control character, no surrounding spaces.
     *
     * @param string $what "The cause of an ending", "An epitaph"
     *
     * @throws InvalidEnding when the value is empty, too long, holds a control character other than a line break, or
     *                       surrounding spaces
     */
    public static function prose(string $value, int $length, string $what): string
    {
        if (1 !== preg_match('/^(?:[^\p{C}]|\n){1,'.$length.'}$/uD', $value) || trim($value) !== $value) {
            throw InvalidEnding::because(\sprintf('%s is 1 to %d characters, without control characters other than line breaks, nor surrounding spaces.', $what, $length));
        }

        return $value;
    }
}
