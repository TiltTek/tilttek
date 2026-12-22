<?php

declare(strict_types=1);

namespace Tilttek\Weather\Wind;

/**
 * The eight points of the compass a wind comes from, each covering 45 degrees centred on it.
 */
enum CompassPoint: string
{
    case North = 'north';
    case NorthEast = 'north-east';
    case East = 'east';
    case SouthEast = 'south-east';
    case South = 'south';
    case SouthWest = 'south-west';
    case West = 'west';
    case NorthWest = 'north-west';

    /**
     * @param float $degrees from 0, the north, to 360, clockwise
     */
    public static function of(float $degrees): self
    {
        return self::cases()[round($degrees / 45) % 8];
    }
}
