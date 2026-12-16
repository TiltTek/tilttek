<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Application\Contract;

/**
 * A game as its store last wrote it: the plain values `Game::toArray()` writes, and the revision of that write.
 */
final readonly class GameRecord
{
    /**
     * @param array<array-key, mixed> $values
     * @param int                     $revision 0 for a game just created, then one more at each write
     */
    public function __construct(
        public array $values,
        public int $revision,
    ) {
    }
}
