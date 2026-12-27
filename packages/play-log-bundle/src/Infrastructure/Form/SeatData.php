<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Form;

use Tilttek\PlayLog\Seat;

/**
 * A line of the players, as the form gives it: nobody, a guest, or a member.
 *
 * @internal
 */
final class SeatData
{
    /** A guest; no identifier of a member is written so. */
    public const string GUEST = '-';

    public function __construct(
        public ?string $who = null,
        public ?int $score = null,
        public bool $winner = false,
    ) {
    }

    public static function of(Seat $seat): self
    {
        return new self($seat->member ?? self::GUEST, $seat->score, $seat->winner);
    }

    public function isEmpty(): bool
    {
        return null === $this->who;
    }

    public function seat(): Seat
    {
        return new Seat(self::GUEST === $this->who ? null : $this->who, $this->score, $this->winner);
    }
}
