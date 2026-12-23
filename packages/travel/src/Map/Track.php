<?php

declare(strict_types=1);

namespace Tilttek\Travel\Map;

use Tilttek\Travel\Exception\InvalidTravel;
use Tilttek\Travel\Leg;
use Tilttek\Travel\Route;

/**
 * A trail as it is drawn on the map: straight lines from point to point, each counted in whole metres.
 */
final readonly class Track
{
    /** One leg of a route for each line. */
    public const int MAX_POINTS = Route::MAX_LEGS + 1;

    /** @var non-empty-list<MapPoint> */
    public array $points;

    public int $metres;

    /**
     * @param array<array-key, MapPoint> $points 2 to 1 001, never the same twice in a row
     */
    public function __construct(array $points)
    {
        if (\count($points) < 2 || \count($points) > self::MAX_POINTS) {
            throw InvalidTravel::because(\sprintf('A track has 2 to %d points, not %d.', self::MAX_POINTS, \count($points)));
        }

        $drawn = [];
        $metres = 0;
        $last = null;

        foreach ($points as $point) {
            if ($last instanceof MapPoint) {
                if ($point->equals($last)) {
                    throw InvalidTravel::because('A track never stays on the same point.');
                }

                $metres += $last->metresTo($point);
            }

            $drawn[] = $point;
            $last = $point;
        }

        $this->points = $drawn;
        $this->metres = $metres;
    }

    public static function through(MapPoint ...$points): self
    {
        return new self($points);
    }

    /**
     * The route along the track over one terrain, one leg a line, so a position means the same on both.
     *
     * @throws InvalidTravel when a line is longer than a leg may be
     */
    public function route(string $terrain): Route
    {
        $legs = [];

        foreach (\array_slice($this->points, 1) as $index => $point) {
            $legs[] = new Leg($terrain, $this->points[$index]->metresTo($point));
        }

        return new Route($legs);
    }

    /**
     * Where to leave the track to reach a place across open ground, and how far that is: the nearest spot of the track,
     * between two points of it as well as on one; the first one reached on a tie.
     */
    public function detourTo(MapPoint $place): Detour
    {
        $spots = [];
        $travelled = 0;
        $index = 0;

        do {
            $start = $this->points[$index];
            $end = $this->points[++$index];
            $lineEast = $end->east - $start->east;
            $lineNorth = $end->north - $start->north;
            $placeEast = $place->east - $start->east;
            $placeNorth = $place->north - $start->north;

            // The share of the line, 0 to 1, at the foot of the perpendicular from the place.
            $share = max(0.0, min(1.0, ($placeEast * $lineEast + $placeNorth * $lineNorth) / ($lineEast ** 2 + $lineNorth ** 2)));
            $metres = $start->metresTo($end);
            $spots[] = [
                sqrt(($placeEast - $share * $lineEast) ** 2 + ($placeNorth - $share * $lineNorth) ** 2),
                $travelled + (int) round($share * $metres),
                new MapPoint($start->east + (int) round($share * $lineEast), $start->north + (int) round($share * $lineNorth)),
            ];
            $travelled += $metres;
        } while (isset($this->points[$index + 1]));

        // Compared by distance first, then by position.
        [$away, $position, $leavesAt] = min($spots);

        return new Detour($position, $leavesAt, (int) round($away));
    }
}
