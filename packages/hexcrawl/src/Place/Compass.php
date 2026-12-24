<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Place;

/**
 * The eight winds of a hint. The top of the map is the north.
 */
enum Compass: string
{
    case North = 'north';
    case NorthEast = 'north-east';
    case East = 'east';
    case SouthEast = 'south-east';
    case South = 'south';
    case SouthWest = 'south-west';
    case West = 'west';
    case NorthWest = 'north-west';
}
