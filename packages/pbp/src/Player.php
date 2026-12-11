<?php

declare(strict_types=1);

namespace Tilttek\Pbp;

use DateTimeImmutable;
use Tilttek\Pbp\Internal\Guard;

/**
 * A member seated at the game with the character they play: the character's identifier links each of their posts to its
 * sheet, and its name signs what they say in character.
 */
final readonly class Player
{
    public const int MAX_CHARACTER_NAME_BYTES = 100;

    /**
     * @param string $character the identifier of the character's sheet, kept on each post in character
     */
    public function __construct(
        public string $game,
        public string $member,
        public string $character,
        public string $characterName,
        public DateTimeImmutable $joinedAt,
    ) {
        Guard::identifier($game, 'a game');
        Guard::identifier($member, 'a member');
        Guard::identifier($character, 'a character');
        Guard::text($characterName, self::MAX_CHARACTER_NAME_BYTES, 'The name of a character');
    }
}
