<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Place;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;
use Tilttek\Hexcrawl\Plane;

/**
 * Remarkable places spread over a map, no two nearer than a distance.
 *
 * The candidates are taken in the order of an XXH3 hash of the seed and their hexagon, each kept when it is far enough
 * from those kept before. Fewer places than asked is an answer: it says how many found room with this seed, not the
 * most the map could hold.
 */
final class Spacing
{
    private function __construct()
    {
    }

    /**
     * @param string      $seed       1 to {@see Limits::SEED_BYTES} bytes
     * @param list<Axial> $candidates the hexagons a place may take, in any order, at most {@see Limits::CANDIDATES}
     * @param int         $wanted     1 to {@see Limits::SITES}
     * @param int         $metres     the least distance between two places, as the crow flies, 1 to {@see Limits::METRES}
     *
     * @return list<Axial>
     *
     * @throws InvalidMap when a value is out of its bounds
     */
    public static function sites(string $seed, array $candidates, int $wanted, int $metres, MapScale $scale): array
    {
        Limits::check(\strlen($seed), 1, Limits::SEED_BYTES, 'The bytes of a seed');
        Limits::check(\count($candidates), 0, Limits::CANDIDATES, 'The candidates of a placement');
        Limits::check($wanted, 1, Limits::SITES, 'The places wanted');
        Limits::check($metres, 1, Limits::METRES, 'The distance between two places');

        $ranked = [];
        foreach ($candidates as $candidate) {
            $key = Limits::hex($candidate, 'a candidate')->key();
            $rank = hash('xxh3', $seed."\0".$key);
            $ranked[$rank.$key] = $candidate;
        }

        ksort($ranked);

        $squaredMetresOfAStep = $scale->hexMetres * $scale->hexMetres;
        $sites = [];
        foreach ($ranked as $candidate) {
            if (array_all($sites, static fn (Axial $site): bool => Plane::squaredSteps($site, $candidate) * $squaredMetresOfAStep >= $metres * $metres)) {
                $sites[] = $candidate;
            }

            if (\count($sites) === $wanted) {
                break;
            }
        }

        return $sites;
    }
}
