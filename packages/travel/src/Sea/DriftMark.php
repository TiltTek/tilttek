<?php

declare(strict_types=1);

namespace Tilttek\Travel\Sea;

use Tilttek\Travel\Map\MapPoint;

/**
 * Where a drifting wreck is at a fictional minute.
 */
final readonly class DriftMark
{
    public function __construct(public int $at, public MapPoint $point)
    {
    }
}
