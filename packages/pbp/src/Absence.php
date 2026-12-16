<?php

declare(strict_types=1);

namespace Tilttek\Pbp;

use DateTimeImmutable;
use Tilttek\Pbp\Exception\InvalidPbp;
use Tilttek\Pbp\Internal\Guard;

/**
 * An absence a member declares ahead: while it lasts, their turn passes to the next player and nobody counts them late.
 */
final readonly class Absence
{
    public const int MAX_REASON_BYTES = 500;

    /**
     * @param DateTimeImmutable $until the end, excluded
     *
     * @throws InvalidPbp when a value is out of its shape, or the absence ends before it starts
     */
    public function __construct(
        public string $game,
        public string $member,
        public DateTimeImmutable $from,
        public DateTimeImmutable $until,
        public string $reason = '',
    ) {
        Guard::identifier($game, 'a game');
        Guard::identifier($member, 'a member');
        Guard::text($reason, self::MAX_REASON_BYTES, 'The reason of an absence', blank: true);

        if ($until <= $from) {
            throw InvalidPbp::because('An absence ends after it starts.');
        }
    }

    public function covers(DateTimeImmutable $at): bool
    {
        return $this->from <= $at && $at < $this->until;
    }

    /** Whether the other declares the same absence: the same member, game, span and reason. */
    public function sameAs(self $other): bool
    {
        return $this->game === $other->game
            && $this->member === $other->member
            && 0 === ($this->from <=> $other->from)
            && 0 === ($this->until <=> $other->until)
            && $this->reason === $other->reason;
    }
}
