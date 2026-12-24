<?php

declare(strict_types=1);

/*
 * The fuzz target of the geometry of places, run by `phil-dev fuzz`: the first two bytes give a place, each following
 * pair of bytes a hexagon. Any input gives a value or the library's own exception, never another error. A border walked
 * the other way keeps its sides and as many crossings; an altitude on a facet stays between those of its corners; every
 * track is in one zone or alone, once.
 */
use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\Orientation;
use Tilttek\Hexcrawl\Border\Border;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Place\EncounterZones;
use Tilttek\Hexcrawl\Place\MapScale;
use Tilttek\Hexcrawl\Relief\Facet;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    $hexes = [];
    foreach (str_split($input, 2) as $pair) {
        if (2 === strlen($pair)) {
            $hexes[] = new Axial(ord($pair[0]) % 32, ord($pair[1]) % 32);
        }
    }

    $place = array_shift($hexes);
    if (null === $place) {
        return;
    }

    try {
        $border = new Border($hexes);
        $reversed = new Border(array_reverse($hexes));
        if ($border->sideOf($place) !== $reversed->sideOf($place)) {
            throw new LogicException('A border walked the other way moves the place.');
        }

        if (count($border->crossings()) !== count($reversed->crossings())) {
            throw new LogicException('A border walked the other way crosses itself another number of times.');
        }
    } catch (InvalidMap) {
    }

    if (count($hexes) >= 3) {
        try {
            $altitude = new Facet($hexes[0], -50, $hexes[1], 400, $hexes[2], 1200)->altitudeAt($place);
            if ($altitude < -50 || $altitude > 1200) {
                throw new LogicException('An altitude leaves those of the corners.');
            }
        } catch (InvalidMap) {
        }
    }

    try {
        $zones = EncounterZones::from($hexes, 3000, new MapScale(Orientation::Pointy, 1000));
    } catch (InvalidMap) {
        return;
    }

    $found = $zones->alone;
    foreach ($zones->zones as $zone) {
        $found = [...$found, ...$zone->tracks];
    }

    $keys = array_map(static fn (Axial $hex): string => $hex->key(), $found);
    $given = array_unique(array_map(static fn (Axial $hex): string => $hex->key(), $hexes));
    sort($keys);
    sort($given);
    if ($keys !== $given) {
        throw new LogicException('A track is lost or counted twice.');
    }
});
$config->setMaxLen(120);
