<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Internal;

use Tilttek\PlayerKnowledge\Exception\InvalidKnowledge;

/**
 * The shape of the title of a secret.
 *
 * @internal
 */
final class Text
{
    /** The longest title, in characters. */
    public const int MAX_TITLE = 150;

    /** A title: 1 to 150 characters, none of them a control, format or unassigned character. */
    private const string TITLE = '/^[^\p{C}]{1,150}$/uD';

    private function __construct()
    {
    }

    /**
     * @throws InvalidKnowledge when the value is empty, too long, holds a control character or surrounding spaces
     */
    public static function title(string $value): string
    {
        if (1 !== preg_match(self::TITLE, $value) || trim($value) !== $value) {
            throw InvalidKnowledge::because(\sprintf('The title of a secret is 1 to %d characters, without control characters or surrounding spaces.', self::MAX_TITLE));
        }

        return $value;
    }
}
