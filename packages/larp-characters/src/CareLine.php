<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

/**
 * One line of a care roster: the character as the team knows it at the event, its player, and the note to read.
 */
final readonly class CareLine
{
    public function __construct(
        public string $character,
        public string $name,
        public ?string $player,
        public string $note,
    ) {
    }
}
