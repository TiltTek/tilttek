<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\View;

/**
 * One player's spotlight at a moment: the milliseconds they held the scene, the scenes they were given, their share of
 * the table's time in basis points (10 000 is all of it), whether they hold the scene, their place in the queue from 1
 * and how long they have waited, how long since their last scene ended — null before their first, 0 while they hold
 * one — and whether they are behind.
 */
final readonly class PlayerSpotlight
{
    public function __construct(
        public string $player,
        public int $held,
        public int $scenes,
        public int $share,
        public bool $holding,
        public ?int $waitingPosition,
        public ?int $waitingFor,
        public ?int $sinceLastScene,
        public bool $behind,
    ) {
    }

    /**
     * @return array{player: string, held: int, scenes: int, share: int, holding: bool, waitingPosition: ?int, waitingFor: ?int, sinceLastScene: ?int, behind: bool}
     */
    public function toArray(): array
    {
        return [
            'player' => $this->player,
            'held' => $this->held,
            'scenes' => $this->scenes,
            'share' => $this->share,
            'holding' => $this->holding,
            'waitingPosition' => $this->waitingPosition,
            'waitingFor' => $this->waitingFor,
            'sinceLastScene' => $this->sinceLastScene,
            'behind' => $this->behind,
        ];
    }

    /**
     * What every player of the table sees of this one: whether they hold the scene and their place in the queue.
     *
     * @return array{player: string, holding: bool, waitingPosition: ?int}
     */
    public function toTableArray(): array
    {
        return [
            'player' => $this->player,
            'holding' => $this->holding,
            'waitingPosition' => $this->waitingPosition,
        ];
    }
}
