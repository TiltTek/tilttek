<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;

/**
 * One game of a LARP résumé: its title, the year, what the person was there, perhaps the character played; hidden
 * records are read by their owner only, whatever the sharing.
 */
final readonly class PlayRecord
{
    public const int FIRST_YEAR = 1950;

    public const int LAST_YEAR = 2200;

    /**
     * @throws InvalidLarpCharacters when the game or the character is not one line of 1 to 200 characters, or the year
     *                               is out of `FIRST_YEAR` to `LAST_YEAR`
     */
    public function __construct(
        public string $game,
        public int $year,
        public PlayRole $role = PlayRole::Player,
        public ?string $character = null,
        public bool $hidden = false,
    ) {
        Text::line($game, 'The game of a résumé record');

        if (null !== $character) {
            Text::line($character, 'The character of a résumé record');
        }

        if ($year < self::FIRST_YEAR || $year > self::LAST_YEAR) {
            throw InvalidLarpCharacters::because(\sprintf('The year of a résumé record is %d to %d.', self::FIRST_YEAR, self::LAST_YEAR));
        }
    }

    public function withHidden(bool $hidden = true): self
    {
        return new self($this->game, $this->year, $this->role, $this->character, $hidden);
    }
}
