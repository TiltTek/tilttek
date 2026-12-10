<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats;

/**
 * How many of the sessions held a player came to.
 */
final readonly class Attendance
{
    public function __construct(public string $player, public int $attended, public int $held)
    {
    }

    /**
     * The share of the sessions held the player came to, from 0 to 1.
     */
    public function rate(): float
    {
        return $this->attended / $this->held;
    }
}
