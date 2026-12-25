<?php

declare(strict_types=1);

namespace Tilttek\WestMarches;

use Tilttek\WestMarches\Exception\InvalidWestMarches;
use Tilttek\WestMarches\Internal\Guard;

/**
 * What one character of the party brought back from an outing: gold won or spent, levels gained, or its death.
 */
final readonly class CharacterOutcome
{
    /**
     * @param int $gold   won when positive, spent or lost when negative
     * @param int $levels gained during the outing
     *
     * @throws InvalidWestMarches when a value is out of its shape or its range
     */
    public function __construct(
        public string $character,
        public int $gold = 0,
        public int $levels = 0,
        public bool $died = false,
    ) {
        Guard::identifier($character, 'a character');
        Guard::range($gold, -Character::MAX_GOLD, Character::MAX_GOLD, 'The gold of an outcome');
        Guard::range($levels, 0, Character::MAX_LEVEL - 1, 'The levels of an outcome');
    }
}
