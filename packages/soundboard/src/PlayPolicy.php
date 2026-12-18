<?php

declare(strict_types=1);

namespace Tilttek\Soundboard;

/**
 * Who may play the sounds of a board: the game master always, then every player or only the ones named.
 */
final readonly class PlayPolicy
{
    public string $gameMaster;

    /** @var list<string> */
    public array $players;

    /**
     * @param iterable<string> $players the players allowed besides the game master, ignored when $everyone is true
     *
     * @throws Exception\InvalidSound when an identifier is empty, longer than 128 characters or not on one line
     */
    public function __construct(string $gameMaster, iterable $players = [], public bool $everyone = false)
    {
        $this->gameMaster = Text::line($gameMaster, 'A player identifier', 128);
        $allowed = [];
        foreach ($players as $player) {
            $allowed[] = Text::line($player, 'A player identifier', 128);
        }
        $this->players = array_values(array_unique($allowed));
    }

    public function allows(string $player): bool
    {
        return $this->everyone || $player === $this->gameMaster || \in_array($player, $this->players, true);
    }
}
