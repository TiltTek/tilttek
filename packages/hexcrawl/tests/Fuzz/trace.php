<?php

declare(strict_types=1);

/*
 * The fuzz target of the simplification of a trace, run by `phil-dev fuzz`: the first byte gives the tolerance, the
 * second a waypoint, each following pair of bytes a hexagon. Any input gives the indexes kept or the library's own
 * exception, never another error. The indexes rise strictly from the first hexagon to the last and keep the waypoint;
 * a larger tolerance never keeps more.
 */
use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Exception\InvalidMap;
use Tilttek\Hexcrawl\Route\Trace;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    if (strlen($input) < 4) {
        return;
    }

    $tolerance = ord($input[0]) * 4;
    $hexes = [];
    foreach (str_split(substr($input, 2), 2) as $pair) {
        if (2 === strlen($pair)) {
            $hexes[] = new Axial(ord($pair[0]) - 128, ord($pair[1]) - 128);
        }
    }

    $waypoint = ord($input[1]) % max(count($hexes), 1);

    try {
        $trace = new Trace($hexes);
        $kept = $trace->simplified(min($tolerance, 1000), [$waypoint]);
        $coarser = $trace->simplified(1000, [$waypoint]);
    } catch (InvalidMap) {
        return;
    }

    if (0 !== $kept[0] || count($hexes) - 1 !== $kept[count($kept) - 1] || !in_array($waypoint, $kept, true)) {
        throw new LogicException('The simplified trace loses an end or the waypoint.');
    }

    foreach (array_slice($kept, 1) as $place => $index) {
        if ($index <= $kept[$place] && count($hexes) > 1) {
            throw new LogicException('The indexes do not rise strictly.');
        }
    }

    if (count($coarser) > count($kept)) {
        throw new LogicException('A larger tolerance keeps more hexagons.');
    }
});
$config->setMaxLen(4_000);
