<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook;

use Tilttek\PlayerHandbook\Internal\Guard;

/**
 * Who among the players reads a section: none of them (the game master only), every one, or the ones named.
 */
final readonly class Audience
{
    public const int MAX_PLAYERS = 100;

    /**
     * @param list<string> $players sorted, each once
     */
    private function __construct(
        public bool $everyone,
        public array $players,
    ) {
    }

    /** The game master only: the audience of a section that does not name one, so nothing is shown by mistake. */
    public static function gameMaster(): self
    {
        return new self(false, []);
    }

    public static function everyone(): self
    {
        return new self(true, []);
    }

    /**
     * @param list<string> $players
     *
     * @throws Exception\InvalidHandbook when an identifier is out of its shape, or there are none or more than 100
     */
    public static function players(array $players): self
    {
        foreach ($players as $player) {
            Guard::identifier($player, 'a player');
        }

        $players = array_unique($players);
        sort($players, \SORT_STRING);
        Guard::range(\count($players), 1, self::MAX_PLAYERS, 'The players named by an audience');

        return new self(false, $players);
    }

    public function includes(string $player): bool
    {
        return $this->everyone || \in_array($player, $this->players, true);
    }
}
