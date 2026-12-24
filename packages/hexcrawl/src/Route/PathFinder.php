<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Route;

use SplMinHeap;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;

/**
 * The cheapest path between two places, by Dijkstra's algorithm on the six neighbours of each hexagon: a longer road
 * wins over a marsh when it costs less.
 */
final class PathFinder
{
    private function __construct()
    {
    }

    /**
     * The path that costs the least, or null when none joins the two places. Between hexagons as cheap to reach, the
     * one reached first goes first, its neighbours in the order of the directions, so that the same map always gives
     * the same path. A party may start where nobody passes, never arrive there.
     *
     * @throws InvalidMap when a place is outside the map, or the path is longer than {@see Limits::ROUTE}
     */
    public static function cheapest(CostMap $map, Axial $from, Axial $to): ?Path
    {
        $map->costOf($from);
        $map->costOf($to);

        $costs = [$from->key() => 0];
        $previous = [];
        /** @var SplMinHeap<array{int, int, Axial}> $open */
        $open = new SplMinHeap();
        $hex = $from;
        while (!$hex->equals($to)) {
            foreach ($map->waysFrom($hex) as [$neighbor, $cost]) {
                $key = $neighbor->key();
                // The cost is the one of the hexagon walked into, whatever the side: the first way in is the cheapest.
                if (isset($costs[$key])) {
                    continue;
                }

                $costs[$key] = $costs[$hex->key()] + $cost;
                $previous[$key] = $hex;
                // The count of the hexagons reached settles a tie: a heap leaves the order of equal costs undefined.
                $open->insert([$costs[$key], \count($costs), $neighbor]);
            }

            if ($open->isEmpty()) {
                return null;
            }

            [,, $hex] = $open->extract();
        }

        $hexes = [];
        for ($step = $to; $step instanceof Axial; $step = $previous[$step->key()] ?? null) {
            $hexes[] = $step;
        }

        return new Path(new Route(array_reverse($hexes)), $costs[$to->key()]);
    }
}
