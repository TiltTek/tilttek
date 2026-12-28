<?php

declare(strict_types=1);

namespace Tilttek\Tournament;

use DateTimeImmutable;

/**
 * A round in a participant's schedule: the stage, the round and its date when set, the pool, the opponent and the side,
 * or a bye or a rest, whether the round is published or only foreseen by the Berger table of the pool, and the outcome
 * from the side of the participant who plays first: the result that counts, or the forfeit to come of a match against a
 * participant who withdrew.
 */
final readonly class ScheduledGame
{
    public function __construct(
        public string $stage,
        public int $round,
        public ?string $opponent,
        public bool $first,
        public bool $rest = false,
        public ?string $pool = null,
        public ?DateTimeImmutable $startsAt = null,
        public bool $published = true,
        public ?Outcome $outcome = null,
    ) {
    }

    /**
     * Whether the participant has no opponent this round: a bye, or a rest.
     */
    public function isBye(): bool
    {
        return null === $this->opponent;
    }
}
