<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Place;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Limits;
use Tilttek\Hexcrawl\Plane;

/**
 * The relay each hamlet belongs to, the nearest as the crow flies: a ferry or a closed pass does not count.
 */
final class Relays
{
    private function __construct()
    {
    }

    /**
     * @param list<Axial> $hamlets at most {@see Limits::PLACES}
     * @param list<Axial> $relays  1 to {@see Limits::PLACES}
     *
     * @return list<int> the index of the relay of each hamlet, the first of the list when two are as near
     *
     * @throws InvalidMap when there is no relay, there are too many places, or one is too far from the origin
     */
    public static function nearest(array $hamlets, array $relays): array
    {
        Limits::check(\count($hamlets), 0, Limits::PLACES, 'The hamlets of a map');
        Limits::check(\count($relays), 1, Limits::PLACES, 'The relays of a map');
        foreach ($relays as $relay) {
            Limits::hex($relay, 'a relay');
        }

        return array_map(static function (Axial $hamlet) use ($relays): int {
            Limits::hex($hamlet, 'a hamlet');
            $nearest = 0;
            foreach ($relays as $index => $relay) {
                if (Plane::squaredSteps($hamlet, $relay) < Plane::squaredSteps($hamlet, $relays[$nearest])) {
                    $nearest = $index;
                }
            }

            return $nearest;
        }, $hamlets);
    }
}
