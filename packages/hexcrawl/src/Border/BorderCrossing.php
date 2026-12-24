<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Border;

use Tilttek\Grid\Hex\Axial;

/**
 * Two sides of a border that meet though they do not follow each other: most often two stones given in the wrong order.
 */
final readonly class BorderCrossing
{
    /**
     * @param int   $first  the index of the stone the first side starts from
     * @param int   $second the index of the stone the second side starts from
     * @param Axial $hex    the hexagon nearest the place where they meet
     */
    public function __construct(public int $first, public int $second, public Axial $hex)
    {
    }
}
