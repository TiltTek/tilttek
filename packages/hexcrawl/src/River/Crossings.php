<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\River;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Route\Route;

/**
 * The river crossings of a route, for the game master to say how each is made before the party sets out.
 *
 * A crossing is a step from a hexagon off the river into a hexagon of the river: a route that follows the river for a
 * while crosses it once, and a route that loops over itself on dry land adds none.
 */
final class Crossings
{
    /**
     * @param list<Axial> $prepared the hexagons where a bridge, a ford or a ferry is already written
     *
     * @return list<Crossing>
     */
    public static function of(Route $route, River $river, array $prepared = []): array
    {
        $crossings = [];
        $previousOnRiver = true;
        foreach ($route->hexes as $index => $hex) {
            $onRiver = $river->contains($hex);
            if ($onRiver && !$previousOnRiver) {
                $crossings[] = new Crossing($hex, $index, self::isListed($hex, $prepared));
            }

            $previousOnRiver = $onRiver;
        }

        return $crossings;
    }

    /**
     * The crossings with nothing written yet.
     *
     * @param list<Axial> $prepared
     *
     * @return list<Crossing>
     */
    public static function unprepared(Route $route, River $river, array $prepared = []): array
    {
        return array_values(array_filter(self::of($route, $river, $prepared), static fn (Crossing $crossing): bool => !$crossing->prepared));
    }

    /**
     * @param list<Axial> $hexes
     */
    private static function isListed(Axial $hex, array $hexes): bool
    {
        return array_any($hexes, static fn (Axial $listed): bool => $listed->equals($hex));
    }
}
