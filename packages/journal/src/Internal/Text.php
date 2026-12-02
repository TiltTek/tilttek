<?php

declare(strict_types=1);

namespace Tilttek\Journal\Internal;

use Tilttek\Journal\Exception\InvalidJournal;

/**
 * The shapes of the texts of an entry: its title, a name a mention gives, and the text of a block.
 *
 * @internal
 */
final class Text
{
    /** The longest title or name, in characters. */
    public const int MAX_NAME = 150;

    /** The longest text of a block, in characters. */
    public const int MAX_BLOCK = 20_000;

    /** A name: 1 to 150 characters, none of them a control, format or unassigned character. */
    private const string NAME = '/^[^\p{C}]{1,150}$/uD';

    /** A character a block may not hold: a control character other than the tab, the line feed and the return. */
    private const string FORBIDDEN = '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/';

    private function __construct()
    {
    }

    /**
     * @param string $what "the title of an entry", "the name a mention gives"
     *
     * @throws InvalidJournal when the value is empty, too long, holds a control character or surrounding spaces
     */
    public static function name(string $value, string $what): string
    {
        if (!self::isName($value)) {
            throw InvalidJournal::because(\sprintf('%s is 1 to %d characters, without control characters or surrounding spaces.', ucfirst($what), self::MAX_NAME));
        }

        return $value;
    }

    /** Whether the value has the shape of a name. */
    public static function isName(string $value): bool
    {
        return 1 === preg_match(self::NAME, $value) && trim($value) === $value;
    }

    /**
     * @throws InvalidJournal when the text is empty, longer than 20 000 characters, not UTF-8 or holds a control
     *                        character
     */
    public static function block(string $value): string
    {
        if ('' === $value || 1 !== preg_match('//u', $value) || 1 === preg_match(self::FORBIDDEN, $value) || mb_strlen($value, 'UTF-8') > self::MAX_BLOCK) {
            throw InvalidJournal::because(\sprintf('The text of a block is 1 to %d characters of UTF-8, without control characters but the tab and the line breaks.', self::MAX_BLOCK));
        }

        return $value;
    }
}
