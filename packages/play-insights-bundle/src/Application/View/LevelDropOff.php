<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Application\View;

/**
 * How many reached a level of a track over a period, and how many of them went no further: the reached of this level
 * less the reached of the next, never below zero.
 */
final readonly class LevelDropOff
{
    public function __construct(
        public string $track,
        public int $level,
        public int $reached,
        public int $stopped,
    ) {
    }
}
