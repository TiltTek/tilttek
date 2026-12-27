<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\View;

/**
 * How the time was shared over the sessions of a campaign, for the game master alone: the sessions that counted some
 * time, the milliseconds counted in all, and each player's part, in the order they first sat, never ranked.
 */
final readonly class CampaignView
{
    /**
     * @param list<PlayerCampaign> $players in the order they first sat
     */
    public function __construct(public int $sessions, public int $total, public array $players)
    {
    }

    /**
     * The player's part, or null when they sat at none of the sessions.
     */
    public function player(string $id): ?PlayerCampaign
    {
        return array_find($this->players, static fn (PlayerCampaign $player): bool => $player->player === $id);
    }

    /**
     * @return array{sessions: int, total: int, players: list<array{player: string, sessions: int, held: int, scenes: int, total: int, share: int, evenShare: int}>}
     */
    public function toArray(): array
    {
        return [
            'sessions' => $this->sessions,
            'total' => $this->total,
            'players' => array_map(static fn (PlayerCampaign $player): array => $player->toArray(), $this->players),
        ];
    }
}
