<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Place;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;
use Tilttek\Hexcrawl\Plane;

/**
 * The zones of encounters that the tracks of a creature draw on the map.
 *
 * Three tracks, not in line and each within the distance of the two others, make a triangle that covers every hexagon
 * whose centre is inside it or on its sides; triangles that share a hexagon make one zone. Two groups of tracks
 * therefore stay apart, with the valley between them free, where one outline around all the tracks would cover it.
 */
final readonly class EncounterZones
{
    /**
     * @param list<EncounterZone> $zones in the order of their first track
     * @param list<Axial>         $alone the tracks in no zone, for the game master to see them too
     */
    private function __construct(public array $zones, public array $alone)
    {
    }

    /**
     * @param list<Axial> $tracks a hexagon given twice counts once; at most {@see Limits::TRACKS} hexagons
     * @param int         $metres the farthest two tracks of a triangle lie apart, 1 metre to {@see Limits::REACH}
     *                            hexagons
     *
     * @throws InvalidMap when there are too many tracks, one is too far from the origin, or the distance is out of its
     *                    bounds
     */
    public static function from(array $tracks, int $metres, MapScale $scale): self
    {
        $unique = [];
        foreach ($tracks as $track) {
            $unique[Limits::hex($track, 'a track')->key()] = $track;
        }

        Limits::check(\count($unique), 0, Limits::TRACKS, 'The tracks of a map');
        Limits::check($metres, 1, Limits::REACH * $scale->hexMetres, 'The distance between two tracks');

        $covered = [];
        foreach (self::triangles(array_values($unique), $metres, $scale) as $triangle) {
            $covered = self::joined($covered, self::hexesOf(...$triangle));
        }

        $zones = [];
        $alone = [];
        foreach ($unique as $key => $track) {
            $place = array_find_key($covered, static fn (array $hexes): bool => isset($hexes[$key]));
            if (null === $place) {
                $alone[] = $track;
            } else {
                $zones[$place][] = $track;
            }
        }

        return new self(
            array_map(
                static fn (int $place, array $found): EncounterZone => new EncounterZone(self::rowByRow($covered[$place]), $found),
                array_keys($zones),
                $zones,
            ),
            $alone,
        );
    }

    /**
     * @param list<Axial> $tracks
     *
     * @return iterable<array{Axial, Axial, Axial}>
     */
    private static function triangles(array $tracks, int $metres, MapScale $scale): iterable
    {
        foreach ($tracks as $index => $a) {
            $near = array_values(array_filter(
                \array_slice($tracks, $index + 1),
                static fn (Axial $track): bool => $scale->isWithin($a, $track, $metres),
            ));
            foreach ($near as $place => $b) {
                foreach (\array_slice($near, $place + 1) as $c) {
                    if (0 !== Plane::turn($a, $b, $c) && $scale->isWithin($b, $c, $metres)) {
                        yield [$a, $b, $c];
                    }
                }
            }
        }
    }

    /**
     * @return array<string, Axial> by {@see Axial::key()}
     */
    private static function hexesOf(Axial $a, Axial $b, Axial $c): array
    {
        $hexes = [];
        foreach (range(min($a->q, $b->q, $c->q), max($a->q, $b->q, $c->q)) as $q) {
            foreach (range(min($a->r, $b->r, $c->r), max($a->r, $b->r, $c->r)) as $r) {
                $hex = new Axial($q, $r);
                if (min(Plane::weights($a, $b, $c, $hex)) >= 0) {
                    $hexes[$hex->key()] = $hex;
                }
            }
        }

        return $hexes;
    }

    /**
     * The zones with one more triangle, which joins every zone it shares a hexagon with.
     *
     * @param list<array<string, Axial>> $zones
     * @param array<string, Axial>       $triangle
     *
     * @return list<array<string, Axial>>
     */
    private static function joined(array $zones, array $triangle): array
    {
        $apart = [];
        foreach ($zones as $zone) {
            if ([] === array_intersect_key($zone, $triangle)) {
                $apart[] = $zone;
            } else {
                $triangle += $zone;
            }
        }

        return [...$apart, $triangle];
    }

    /**
     * @param array<string, Axial> $hexes
     *
     * @return list<Axial>
     */
    private static function rowByRow(array $hexes): array
    {
        usort($hexes, static fn (Axial $a, Axial $b): int => [$a->r, $a->q] <=> [$b->r, $b->q]);

        return $hexes;
    }
}
