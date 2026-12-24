<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Exception\InvalidMap;

/**
 * The bounds of every value the library takes. They keep each computation within 64-bit integers: the products of the
 * relief interpolation, of the trace simplification and of the geometry of places are bounded by them.
 */
final class Limits
{
    /** The columns or rows of a map. */
    public const int MAP_SIDE = 512;

    /** The octaves of a relief. */
    public const int OCTAVES = 8;

    /** The wavelength of an octave, in hexagons. */
    public const int WAVELENGTH = 512;

    /** The amplitude of an octave, in metres. */
    public const int AMPLITUDE = 10_000;

    /** The base altitude of a relief, below or above zero, in metres. */
    public const int BASE_ALTITUDE = 100_000;

    /** The bytes of a seed. */
    public const int SEED_BYTES = 64;

    /** The hexagons of a route or of a trace. */
    public const int ROUTE = 10_000;

    /** The distance of a hexagon of a trace, a border or a place from zero, on each of its three axes. */
    public const int TRACE_COORDINATE = 1024;

    /** The tolerance of a simplification, in tenths of a hexagon. */
    public const int TOLERANCE_TENTHS = 1000;

    /** The metres between the centres of two neighbouring hexagons. */
    public const int HEX_METRES = 100_000;

    /** A distance in metres. */
    public const int METRES = 1_000_000_000;

    /** The cost of walking into a hexagon. */
    public const int COST = 10_000;

    /** The stones of a border. */
    public const int BORDER = 1000;

    /** The hamlets or the relays of a map. */
    public const int PLACES = 1000;

    /** The sites placed at once. */
    public const int SITES = 200;

    /** The candidates of a placement: every hexagon of the largest map. */
    public const int CANDIDATES = self::MAP_SIDE * self::MAP_SIDE;

    /** The tracks read into zones of encounters. */
    public const int TRACKS = 60;

    /** The distance between two tracks of a zone, in hexagons. */
    public const int REACH = 10;

    /** An altitude declared on a map, along a route or at the corner of a facet, below or above zero, in metres. */
    public const int ALTITUDE = 1_000_000;

    private function __construct()
    {
    }

    /**
     * @throws InvalidMap when the value is below the minimum or above the maximum
     */
    public static function check(int $value, int $minimum, int $maximum, string $what): int
    {
        if ($value < $minimum || $value > $maximum) {
            throw InvalidMap::because(\sprintf('%s must be from %d to %d, %d given.', $what, $minimum, $maximum, $value));
        }

        return $value;
    }

    /**
     * @throws InvalidMap when the hexagon is farther than {@see self::TRACE_COORDINATE} from zero on an axis
     */
    public static function hex(Axial $hex, string $what): Axial
    {
        self::check($hex->q, -self::TRACE_COORDINATE, self::TRACE_COORDINATE, 'The q of '.$what);
        self::check($hex->r, -self::TRACE_COORDINATE, self::TRACE_COORDINATE, 'The r of '.$what);
        self::check($hex->s(), -self::TRACE_COORDINATE, self::TRACE_COORDINATE, 'The s of '.$what);

        return $hex;
    }
}
