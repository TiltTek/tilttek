<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Island;

/**
 * A closed line of sides, each touching the next, the last touching the first: a coast or the shore of a lake.
 */
final readonly class Outline
{
    /**
     * @param list<CoastSide> $sides
     */
    public function __construct(public array $sides)
    {
    }
}
