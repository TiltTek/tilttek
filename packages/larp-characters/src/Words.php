<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

/**
 * The few words a printed sheet writes itself, in the language of the game: the labels and titles are the template's.
 */
final readonly class Words
{
    public function __construct(
        public string $yes = 'Yes',
        public string $no = 'No',
        public string $player = 'Player',
        public string $others = 'Others',
    ) {
    }
}
