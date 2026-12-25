<?php

declare(strict_types=1);

namespace Tilttek\WestMarches;

use DateTimeImmutable;

/**
 * A character waiting for a seat, with what the game master weighs to choose.
 */
final readonly class WaitingCharacter
{
    /**
     * @param Character              $character    as the roster holds it now
     * @param DateTimeImmutable      $since        when it joined the waiting list
     * @param DateTimeImmutable|null $lastPlayedAt the last outing its player played in, with any character; null when they
     *                                             have played none
     * @param bool                   $available    active and in no party of an open outing: it can be admitted once a
     *                                             seat is free
     */
    public function __construct(
        public Character $character,
        public DateTimeImmutable $since,
        public ?DateTimeImmutable $lastPlayedAt,
        public bool $available,
    ) {
    }
}
