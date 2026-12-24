<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Border;

use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Exception\InvalidMap;

/**
 * The places that stand on the frontier of several realms. Which one collects the toll stays with the game master.
 */
final class Frontier
{
    private function __construct()
    {
    }

    /**
     * The names of the realms whose borders all pass through a place: none when fewer than two do, or when the place is
     * inside a realm.
     *
     * @param array<array-key, Border> $realms by name
     *
     * @return list<string> in the order of the realms
     *
     * @throws InvalidMap when the place is too far from the origin
     */
    public static function realmsAt(Axial $place, array $realms): array
    {
        $names = [];
        foreach ($realms as $name => $border) {
            $side = $border->sideOf($place);
            if (Side::Inside === $side) {
                return [];
            }

            if (Side::OnBorder === $side) {
                $names[] = (string) $name;
            }
        }

        return \count($names) > 1 ? $names : [];
    }
}
