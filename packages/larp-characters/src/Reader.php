<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;

/**
 * Who reads a LARP résumé: its owner, the team of a game, or anybody. The site says who the reader is from its own
 * session; the résumé decides what they see.
 */
final readonly class Reader
{
    private function __construct(
        public ?string $person,
        public ?string $team,
    ) {
    }

    /**
     * @throws InvalidLarpCharacters when the person is not an identifier
     */
    public static function person(string $person): self
    {
        return new self(Text::identifier($person, 'A reader identifier'), null);
    }

    /**
     * A member of the team of a game, by the identifier of the game.
     *
     * @throws InvalidLarpCharacters when the game is not an identifier
     */
    public static function teamOf(string $game): self
    {
        return new self(null, Text::identifier($game, 'A game identifier'));
    }

    public static function anybody(): self
    {
        return new self(null, null);
    }
}
