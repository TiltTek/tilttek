<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Application;

use Tilttek\EscapeRoom\Game;
use Tilttek\EscapeRoom\Room;

/**
 * A game as the bundle keeps it: its identifier, its room, its state, and the revision of the store it was read at,
 * which a move writes back only while no other write came in between.
 */
final readonly class StoredGame
{
    public function __construct(
        public string $id,
        public Room $room,
        public Game $game,
        public int $revision = 0,
    ) {
    }
}
