<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\View;

/**
 * One player's part of the time over the sessions they sat at: how many, the milliseconds they held the scene, the
 * scenes they were given, the milliseconds every player held it at those sessions, their share of them in basis points
 * (10 000 is all of it), and the share an even split between the players of each session would give. Two facts side by
 * side, no judgement: why they differ is the game master's to know.
 */
final readonly class PlayerCampaign
{
    public function __construct(
        public string $player,
        public int $sessions,
        public int $held,
        public int $scenes,
        public int $total,
        public int $share,
        public int $evenShare,
    ) {
    }

    /**
     * @return array{player: string, sessions: int, held: int, scenes: int, total: int, share: int, evenShare: int}
     */
    public function toArray(): array
    {
        return [
            'player' => $this->player,
            'sessions' => $this->sessions,
            'held' => $this->held,
            'scenes' => $this->scenes,
            'total' => $this->total,
            'share' => $this->share,
            'evenShare' => $this->evenShare,
        ];
    }
}
