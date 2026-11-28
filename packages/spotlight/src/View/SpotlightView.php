<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\View;

use Tilttek\Spotlight\Visibility;

/**
 * A table's spotlight at a moment: who holds the scene, whether the table is paused or closed, who sees the counts, the
 * milliseconds counted in all, the player to give the scene to next, the queue of raised hands, each player's count in
 * seat order, and the version read.
 */
final readonly class SpotlightView
{
    /**
     * @param list<string>          $queue   the waiting players, first come first
     * @param list<PlayerSpotlight> $players in seat order
     */
    public function __construct(
        public string $table,
        public ?string $holder,
        public bool $paused,
        public bool $closed,
        public Visibility $visibility,
        public int $total,
        public ?string $suggested,
        public array $queue,
        public array $players,
        public int $version,
    ) {
    }

    /**
     * The player's count, or null when the table has no such player.
     */
    public function player(string $id): ?PlayerSpotlight
    {
        return array_find($this->players, static fn (PlayerSpotlight $player): bool => $player->player === $id);
    }

    /**
     * The whole view as plain data, for the game master.
     *
     * @return array{table: string, holder: ?string, paused: bool, closed: bool, visibility: string, total: int, suggested: ?string, queue: list<string>, players: list<array{player: string, held: int, scenes: int, share: int, holding: bool, waitingPosition: ?int, waitingFor: ?int, sinceLastScene: ?int, behind: bool}>, version: int}
     */
    public function toArray(): array
    {
        return [
            'table' => $this->table,
            'holder' => $this->holder,
            'paused' => $this->paused,
            'closed' => $this->closed,
            'visibility' => $this->visibility->value,
            'total' => $this->total,
            'suggested' => $this->suggested,
            'queue' => $this->queue,
            'players' => array_map(static fn (PlayerSpotlight $player): array => $player->toArray(), $this->players),
            'version' => $this->version,
        ];
    }

    /**
     * The view as plain data for every player of the table: the whole view when the table sees the counts; otherwise who
     * holds the scene and the queue, without the counts, the total or the suggestion.
     *
     * @return array{table: string, holder: ?string, paused: bool, closed: bool, visibility: string, total?: int, suggested?: ?string, queue: list<string>, players: list<array{player: string, holding: bool, waitingPosition: ?int, held?: int, scenes?: int, share?: int, waitingFor?: ?int, sinceLastScene?: ?int, behind?: bool}>, version: int}
     */
    public function toTableArray(): array
    {
        if (Visibility::Table === $this->visibility) {
            return $this->toArray();
        }

        return [
            'table' => $this->table,
            'holder' => $this->holder,
            'paused' => $this->paused,
            'closed' => $this->closed,
            'visibility' => $this->visibility->value,
            'queue' => $this->queue,
            'players' => array_map(static fn (PlayerSpotlight $player): array => $player->toTableArray(), $this->players),
            'version' => $this->version,
        ];
    }
}
