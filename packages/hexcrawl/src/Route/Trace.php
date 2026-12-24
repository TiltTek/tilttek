<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Route;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;

/**
 * A path drawn on the local map — a track, a river, a border — and its simplified form for the regional map.
 *
 * The simplification is the Douglas-Peucker algorithm on the centres of the hexagons: the two ends of a section stay;
 * when a hexagon lies farther than the tolerance from the segment between them, the farthest stays and each side is
 * simplified again. The waypoints the game master keeps — a ford, a stage — cut the trace into sections first, so the
 * simplified trace still passes through them however far the tolerance goes. The simplified trace is a list of indexes
 * into this one: the original stays, with its length, for the local map.
 */
final readonly class Trace
{
    /**
     * @param list<Axial> $hexes
     *
     * @throws InvalidMap when the trace is empty or longer than {@see Limits::ROUTE}, or a hexagon is farther than
     *                    {@see Limits::TRACE_COORDINATE} from zero
     */
    public function __construct(public array $hexes)
    {
        Limits::check(\count($hexes), 1, Limits::ROUTE, 'The hexagons of a trace');
        foreach ($hexes as $hex) {
            Limits::hex($hex, 'a trace');
        }
    }

    /**
     * The indexes of the hexagons the simplified trace keeps, in order.
     *
     * @param int       $toleranceTenths the farthest a dropped hexagon may lie from the simplified trace, in tenths of
     *                                   the distance between the centres of two neighbours, 0 to {@see Limits::TOLERANCE_TENTHS}
     * @param list<int> $waypoints       the indexes of the hexagons the simplified trace keeps whatever the tolerance
     *
     * @return non-empty-list<int>
     *
     * @throws InvalidMap when the tolerance or a waypoint is out of its bounds
     */
    public function simplified(int $toleranceTenths, array $waypoints = []): array
    {
        Limits::check($toleranceTenths, 0, Limits::TOLERANCE_TENTHS, 'The tolerance of a simplification');
        $last = \count($this->hexes) - 1;
        $cuts = [0, $last];
        foreach ($waypoints as $waypoint) {
            $cuts[] = Limits::check($waypoint, 0, $last, 'A waypoint of a trace');
        }

        $cuts = array_unique($cuts);
        sort($cuts);

        $kept = [0];
        foreach (\array_slice($cuts, 1) as $position => $end) {
            $kept = [...$kept, ...$this->section($cuts[$position], $end, $toleranceTenths), $end];
        }

        return $kept;
    }

    /**
     * The hexagons of the simplified trace.
     *
     * @param list<int> $waypoints
     *
     * @return non-empty-list<Axial>
     */
    public function simplifiedHexes(int $toleranceTenths, array $waypoints = []): array
    {
        return array_map(fn (int $index): Axial => $this->hexes[$index], $this->simplified($toleranceTenths, $waypoints));
    }

    /**
     * The indexes kept strictly between two kept ends.
     *
     * @return list<int>
     */
    private function section(int $start, int $end, int $toleranceTenths): array
    {
        [$sx, $sy] = $this->centre($this->hexes[$start]);
        [$ex, $ey] = $this->centre($this->hexes[$end]);
        $dx = $ex - $sx;
        $dy = $ey - $sy;
        // A section that ends where it starts measures from its start: any positive length scales both sides alike.
        $length = max(3 * $dx * $dx + $dy * $dy, 1);

        $farthest = $start;
        $farthestKey = -1;
        for ($index = $start + 1; $index < $end; ++$index) {
            [$x, $y] = $this->centre($this->hexes[$index]);
            $key = $this->distanceKey($x - $sx, $y - $sy, $x - $ex, $y - $ey, $dx, $dy, $length);
            if ($key > $farthestKey) {
                $farthest = $index;
                $farthestKey = $key;
            }
        }

        // The squared distance is key / (4 × length) and the squared tolerance 3 × tenths² / 100, in the squared side
        // of a hexagon: the farthest hexagon stays when 25 × key > 3 × length × tenths².
        if (25 * $farthestKey <= 3 * $length * $toleranceTenths * $toleranceTenths) {
            return [];
        }

        return [
            ...$this->section($start, $farthest, $toleranceTenths),
            $farthest,
            ...$this->section($farthest, $end, $toleranceTenths),
        ];
    }

    /**
     * The centre of a hexagon with points up, in units that keep it whole: x counts halves of the width of a
     * hexagon (√3 / 2 of its side) and y halves of its side.
     *
     * @return array{int, int}
     */
    private function centre(Axial $hex): array
    {
        return [2 * $hex->q + $hex->r, 3 * $hex->r];
    }

    /**
     * Four times the squared distance from a point to the segment, times the squared length of the segment: the same
     * denominator for every point of the section, so that distances compare as whole numbers. A real x is √3 / 2 of x
     * and a real y half of y, hence the 3 that weighs every x² against y².
     */
    private function distanceKey(int $px, int $py, int $qx, int $qy, int $dx, int $dy, int $length): int
    {
        $along = 3 * $dx * $px + $dy * $py;
        if ($along <= 0) {
            return (3 * $px * $px + $py * $py) * $length;
        }

        if ($along >= $length) {
            return (3 * $qx * $qx + $qy * $qy) * $length;
        }

        $cross = $dx * $py - $dy * $px;

        return 3 * $cross * $cross;
    }
}
