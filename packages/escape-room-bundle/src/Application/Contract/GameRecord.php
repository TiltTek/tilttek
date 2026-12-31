<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Application\Contract;

use DateTimeImmutable;

/**
 * A game as its store last wrote it: the plain values `Game::toArray()` writes, the revision of that write, and
 * the moment its countdown reaches zero.
 */
final readonly class GameRecord
{
    /**
     * @param array<array-key, mixed> $values
     * @param int                     $revision 0 for a game just created, then one more at each write
     * @param ?DateTimeImmutable      $deadline as given to the last write; null while the game is paused or over, or once
     *                                          its expiry is claimed
     */
    public function __construct(
        public array $values,
        public int $revision,
        public ?DateTimeImmutable $deadline = null,
    ) {
    }
}
