<?php

declare(strict_types=1);

namespace Tilttek\Badges;

/**
 * How a badge with a price opens: `Gesture` when the member spends the points on it, `Automatic` when the points they
 * earned reach the price — those points are then not spent, the badge marks the milestone.
 */
enum Unlock: string
{
    case Gesture = 'gesture';

    case Automatic = 'automatic';
}
