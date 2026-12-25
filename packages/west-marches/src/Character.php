<?php

declare(strict_types=1);

namespace Tilttek\WestMarches;

use Tilttek\WestMarches\Exception\InvalidWestMarches;
use Tilttek\WestMarches\Internal\Guard;

/**
 * A character of the roster, as it stands after its last outing: its player, its level, its gold, alive or not.
 */
final readonly class Character
{
    public const int MAX_NAME_BYTES = 255;

    public const int MAX_LEVEL = 30;

    public const int MAX_GOLD = 1_000_000_000;

    /**
     * @param string $player   the member who plays it now; the party of each outing keeps who played it then
     * @param int    $revision how many times the store has saved it: 0 for a character not kept yet
     *
     * @throws InvalidWestMarches when a value is out of its shape or its range
     */
    public function __construct(
        public string $id,
        public string $campaign,
        public string $player,
        public string $name,
        public int $level = 1,
        public int $gold = 0,
        public CharacterStatus $status = CharacterStatus::Active,
        public int $revision = 0,
    ) {
        Guard::identifier($id, 'a character');
        Guard::identifier($campaign, 'a campaign');
        Guard::identifier($player, 'a player');
        Guard::text($name, self::MAX_NAME_BYTES, 'The name of a character');
        Guard::range($level, 1, self::MAX_LEVEL, 'The level of a character');
        Guard::range($gold, 0, self::MAX_GOLD, 'The gold of a character');
        Guard::range($revision, 0, \PHP_INT_MAX, 'The revision of a character');
    }

    public function isActive(): bool
    {
        return CharacterStatus::Active === $this->status;
    }

    /** The character handed to another player, its past outings unchanged. */
    public function withPlayer(string $player): self
    {
        return new self($this->id, $this->campaign, $player, $this->name, $this->level, $this->gold, $this->status, $this->revision + 1);
    }

    /**
     * The character that joins an outing or its waiting list: only its revision moves, so that two outings read at once
     * never both take it.
     */
    public function signedUp(): self
    {
        return new self($this->id, $this->campaign, $this->player, $this->name, $this->level, $this->gold, $this->status, $this->revision + 1);
    }

    public function withName(string $name): self
    {
        return new self($this->id, $this->campaign, $this->player, $name, $this->level, $this->gold, $this->status, $this->revision + 1);
    }

    public function retired(): self
    {
        return new self($this->id, $this->campaign, $this->player, $this->name, $this->level, $this->gold, CharacterStatus::Retired, $this->revision + 1);
    }

    /**
     * The character back from an outing.
     *
     * @throws InvalidWestMarches when its gold falls below 0 or its level rises past 30
     */
    public function after(CharacterOutcome $outcome): self
    {
        return new self(
            $this->id,
            $this->campaign,
            $this->player,
            $this->name,
            $this->level + $outcome->levels,
            $this->gold + $outcome->gold,
            $outcome->died ? CharacterStatus::Dead : $this->status,
            $this->revision + 1,
        );
    }
}
