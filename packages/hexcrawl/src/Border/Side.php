<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Border;

/**
 * Where a place lies from a border.
 */
enum Side: string
{
    case Inside = 'inside';

    /** The border passes through the centre of its hexagon. */
    case OnBorder = 'on-border';

    case Outside = 'outside';
}
