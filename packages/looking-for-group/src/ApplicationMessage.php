<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup;

use Tilttek\LookingForGroup\Exception\InvalidPost;

/**
 * What a player writes to the table of a campaign when they apply: who they are, what they hope for.
 */
final readonly class ApplicationMessage
{
    public const int MAX_LENGTH = 1_000;

    private function __construct(
        public string $text,
    ) {
    }

    /**
     * @throws InvalidPost when the text is not UTF-8, is blank once trimmed, or runs past {@see self::MAX_LENGTH}
     *                     characters
     */
    public static function of(string $text): self
    {
        if (!mb_check_encoding($text, 'UTF-8')) {
            throw InvalidPost::because('An application message is UTF-8 text.');
        }

        $trimmed = trim($text);

        if ('' === $trimmed || mb_strlen($trimmed, 'UTF-8') > self::MAX_LENGTH) {
            throw InvalidPost::because(\sprintf('An application message has 1 to %d characters.', self::MAX_LENGTH));
        }

        return new self($trimmed);
    }
}
