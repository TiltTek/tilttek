<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Island;

use Tilttek\Grid\Hex\Axial;

/**
 * Hexagons grouped into regions of neighbours.
 *
 * @internal
 */
final class Regions
{
    private function __construct()
    {
    }

    /**
     * @param array<Axial> $hexes
     * @param bool         $acrossCorners whether two hexagons that face each other across a corner are joined too
     *
     * @return list<non-empty-list<Axial>> the regions in the order of their first hexagon, each in the order given
     */
    public static function of(array $hexes, bool $acrossCorners = false): array
    {
        $regionOf = array_fill_keys(array_map(static fn (Axial $hex): string => $hex->key(), $hexes), null);
        $regions = [];
        foreach ($hexes as $hex) {
            $region = $regionOf[$hex->key()];
            if (null !== $region) {
                $regions[$region][] = $hex;

                continue;
            }

            $region = \count($regions);
            $regions[] = [$hex];
            $regionOf[$hex->key()] = $region;
            $open = [$hex];
            while ([] !== $open) {
                $current = array_pop($open);
                foreach ($acrossCorners ? [...$current->neighbors(), ...$current->diagonals()] : $current->neighbors() as $next) {
                    $key = $next->key();
                    if (\array_key_exists($key, $regionOf) && null === $regionOf[$key]) {
                        $regionOf[$key] = $region;
                        $open[] = $next;
                    }
                }
            }
        }

        return $regions;
    }
}
