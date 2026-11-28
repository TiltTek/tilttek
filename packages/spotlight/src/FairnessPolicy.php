<?php

declare(strict_types=1);

namespace Tilttek\Spotlight;

use Tilttek\Spotlight\Exception\InvalidSpotlight;

/**
 * When a player is behind: their time is below a part of the fair share — the table's time divided by its players —
 * once the table has counted enough time for the shares to mean something.
 */
final readonly class FairnessPolicy
{
    /** The most time a table counts before it flags anyone: a day, in milliseconds. */
    public const int MAX_WARM_UP = 86_400_000;

    /**
     * @param int $behindBelow the part of the fair share, in percent from 1 to 100, under which a player is behind
     * @param int $warmUp      the milliseconds the table counts, in all, before anyone is flagged, from 0 to a day
     *
     * @throws InvalidSpotlight when a value is out of its bounds
     */
    public function __construct(
        public int $behindBelow = 50,
        public int $warmUp = 600_000,
    ) {
        if ($behindBelow < 1 || $behindBelow > 100) {
            throw InvalidSpotlight::because('The part of the fair share under which a player is behind is 1 to 100 percent.');
        }

        if ($warmUp < 0 || $warmUp > self::MAX_WARM_UP) {
            throw InvalidSpotlight::because('The time a table counts before it flags anyone is 0 to a day.');
        }
    }

    /**
     * Whether a player who held so many milliseconds is behind, at a table of so many players that counted so many in
     * all.
     */
    public function isBehind(int $held, int $total, int $players): bool
    {
        return $players > 1 && $total > 0 && $total >= $this->warmUp && $held * 100 * $players < $total * $this->behindBelow;
    }
}
