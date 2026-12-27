<?php

declare(strict_types=1);

namespace Tilttek\SessionPrep;

/**
 * The time a preparation should take, in minutes, beside the time the session lasts: what tells the game master before
 * the session that they prepared too much, and which scenes to cut so that the end is played. Skipped scenes are left
 * out.
 */
final readonly class Timing
{
    /**
     * @param int          $kept      the minutes of the scenes the session keeps: those not optional, and those played
     * @param int          $optional  the minutes of the optional scenes still planned
     * @param ?int         $available the minutes the session lasts, or null when it is not known
     * @param list<string> $cuttable  the keys of the optional scenes still planned, in their order
     * @param list<string> $untimed   the keys of the scenes without a time, which the minutes do not count
     */
    public function __construct(public int $kept, public int $optional, public ?int $available, public array $cuttable, public array $untimed)
    {
    }

    public function total(): int
    {
        return $this->kept + $this->optional;
    }

    /**
     * The minutes prepared beyond the session, 0 when everything fits, or null when the time it lasts is not known.
     */
    public function over(): ?int
    {
        return $this->beyond($this->total());
    }

    /**
     * The same once every optional scene is cut: above 0, scenes the session keeps are too long for it.
     */
    public function overWithoutOptional(): ?int
    {
        return $this->beyond($this->kept);
    }

    private function beyond(int $minutes): ?int
    {
        return null === $this->available ? null : max(0, $minutes - $this->available);
    }
}
