<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge;

use Tilttek\PlayerKnowledge\Exception\InvalidKnowledge;

/**
 * Whose knowledge a page reads: the game master's, who knows every secret; a character's, in the fiction; a player's
 * at the table, which adds what they know out of character; or a player's without a character.
 */
final readonly class Perspective
{
    /**
     * @param list<Knower> $knowers whose revelations count
     */
    private function __construct(public bool $everything, public array $knowers)
    {
    }

    /** The game master: every secret of the campaign. */
    public static function gameMaster(): self
    {
        return new self(true, []);
    }

    /**
     * What the character knows, and every character of the campaign: what it may act on in play.
     *
     * @throws InvalidKnowledge when the identifier is not one
     */
    public static function inCharacter(string $character): self
    {
        return new self(false, [Knower::character($character), Knower::allCharacters()]);
    }

    /**
     * What the player knows at the table: their character's knowledge and their own, out of character.
     *
     * @throws InvalidKnowledge when an identifier is not one
     */
    public static function atTable(string $character, string $player): self
    {
        return new self(false, [Knower::character($character), Knower::allCharacters(), Knower::player($player), Knower::allPlayers()]);
    }

    /**
     * What the player knows out of character, without a character: a spectator, a player between characters.
     *
     * @throws InvalidKnowledge when the identifier is not one
     */
    public static function player(string $player): self
    {
        return new self(false, [Knower::player($player), Knower::allPlayers()]);
    }

    /** Whether a revelation to the knower counts for this perspective. */
    public function counts(Knower $knower): bool
    {
        if ($this->everything) {
            return true;
        }

        return array_any($this->knowers, static fn (Knower $counted): bool => $counted->equals($knower));
    }
}
