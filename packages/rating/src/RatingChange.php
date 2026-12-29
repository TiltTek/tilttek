<?php

declare(strict_types=1);

namespace Tilttek\Rating;

/**
 * How a rated result moved one member's score, in hundredths, and whether it is the highest the member reached.
 */
final readonly class RatingChange
{
    public function __construct(
        public string $member,
        public int $before,
        public int $after,
        public bool $peak,
    ) {
    }

    /**
     * The change in hundredths: above 0 for a gain. After an Elo duel, it lets the member work out their opponent's
     * rating, even a private one: `doc/privacy-and-standings.md` says what to show instead.
     */
    public function delta(): int
    {
        return $this->after - $this->before;
    }
}
