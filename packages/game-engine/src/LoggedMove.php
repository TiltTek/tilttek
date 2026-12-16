<?php

declare(strict_types=1);

namespace Tilttek\GameEngine;

/**
 * A move as the log keeps it: its place in the log, from 1, the move, and whether it drew at random — a move that drew
 * revealed something, and is not taken back.
 */
final readonly class LoggedMove
{
    public function __construct(
        public int $sequence,
        public Move $move,
        public bool $drew = false,
    ) {
    }

    /**
     * The move as plain values, as a log writes each of its moves.
     *
     * @return array{type: string, seat: ?string, payload: array<string, mixed>, drew: bool}
     */
    public function toArray(): array
    {
        return [
            'type' => $this->move->type,
            'seat' => $this->move->seat,
            'payload' => $this->move->payload,
            'drew' => $this->drew,
        ];
    }
}
