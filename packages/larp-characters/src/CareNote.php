<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;

/**
 * What the site knows of the player of a character that the kitchen or the safety team must read: the diet, from
 * phil/meal-planning for instance, and the safety note, from phil/participant-safety-info. The library never keeps it:
 * the site reads it from its own encrypted store each time a roster is drawn.
 */
final readonly class CareNote
{
    public const int MAX_TEXT = 2_000;

    /**
     * @throws InvalidLarpCharacters when a text is blank or longer than `MAX_TEXT` characters
     */
    public function __construct(
        public ?string $diet = null,
        public ?string $safety = null,
    ) {
        foreach ([$diet, $safety] as $text) {
            if (null !== $text && !Text::isText($text, self::MAX_TEXT)) {
                throw InvalidLarpCharacters::because(\sprintf('A care note is 1 to %d characters, not blank.', self::MAX_TEXT));
            }
        }
    }

    /**
     * The part a responsibility reads, or null when there is none.
     */
    public function for(Responsibility $responsibility): ?string
    {
        return Responsibility::Kitchen === $responsibility ? $this->diet : $this->safety;
    }
}
