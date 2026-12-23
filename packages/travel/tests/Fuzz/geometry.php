<?php

declare(strict_types=1);

/*
 * The fuzz target of the map, the tides and the drift, run by `phil-dev fuzz`: the input is read as numbers of four
 * bytes, brought within the bounds of points. Any input gives a value or the library's own exception, never another
 * error. A detour leaves the track on the track, no further from the place than its points are; a crossing is no longer
 * than half the map is wide nor its strokes off the map; a visit comes back before the sea; a drift ends on its last mark.
 */
use Tilttek\Travel\Exception\TravelExceptionInterface;
use Tilttek\Travel\Map\MapPoint;
use Tilttek\Travel\Map\Track;
use Tilttek\Travel\Map\WrappedMap;
use Tilttek\Travel\Sea\Causeway;
use Tilttek\Travel\Sea\CausewayVisit;
use Tilttek\Travel\Sea\Current;
use Tilttek\Travel\Sea\Drift;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    $numbers = array_values(unpack('N*', $input) ?: []);

    if (count($numbers) < 6) {
        return;
    }

    $points = [];

    foreach (array_chunk($numbers, 2) as $pair) {
        if (2 === count($pair)) {
            $points[] = new MapPoint($pair[0] % (2 * MapPoint::MAX_METRES + 1) - MapPoint::MAX_METRES, $pair[1] % (2 * MapPoint::MAX_METRES + 1) - MapPoint::MAX_METRES);
        }
    }

    $place = array_pop($points);

    try {
        $track = new Track($points);
        $detour = $track->detourTo($place);

        if ($detour->position < 0 || $detour->position > $track->metres) {
            throw new LogicException('A detour leaves the track off its ends.');
        }

        foreach ($track->points as $point) {
            if ($detour->away > $place->metresTo($point)) {
                throw new LogicException('A point of the track is nearer than the spot the detour leaves it at.');
            }
        }

        // The spot is rounded on each axis: at most a metre from the true one, and each distance is rounded too.
        if (abs($detour->leavesAt->metresTo($place) - $detour->away) > 2) {
            throw new LogicException('A detour is not as long as the way from where it leaves the track.');
        }
    } catch (TravelExceptionInterface) {
    }

    try {
        $map = new WrappedMap($points[0]->east, $points[1]->east);
        $crossing = $map->crossing($points[0], $place);
        $drawn = 0;

        foreach ($crossing->strokes as $stroke) {
            $drawn += $stroke->from->metresTo($stroke->to);

            if (min($stroke->from->east, $stroke->to->east) < $map->west || max($stroke->from->east, $stroke->to->east) > $map->east) {
                throw new LogicException('A stroke runs off the map.');
            }

            if (2 * abs($stroke->to->east - $stroke->from->east) > $map->width) {
                throw new LogicException('A crossing goes the long way round.');
            }
        }

        if (abs($drawn - $crossing->metres) > 2) {
            throw new LogicException('The strokes are not as long as the crossing.');
        }
    } catch (TravelExceptionInterface) {
    }

    try {
        $causeway = new Causeway($numbers[0], $numbers[1] % 1_000, $numbers[2] % 1_000, 2 + $numbers[3] % 2_000);
        $visit = $causeway->visit($numbers[4], 1 + $numbers[5] % 500);

        if ($visit instanceof CausewayVisit && ($visit->departsAt < $numbers[4] || $visit->departsAt < $visit->opensAt || $visit->minutesThere < 0 || 0 !== ($visit->lowTideAt - $causeway->lowTideAt) % $causeway->cycleMinutes)) {
            throw new LogicException('A visit starts too early, comes back too late or follows another tide.');
        }
    } catch (TravelExceptionInterface) {
    }

    try {
        $currents = array_map(static fn (int $number): Current => new Current($number % 360, $number % 100_001, 1 + $number % 10_080), $numbers);
        $drift = new Drift($place, $numbers[0], $currents);
        $marks = $drift->marks();
        $last = $marks[count($marks) - 1];

        if ($last->at !== $drift->endsAt || !$last->point->equals($drift->at($drift->endsAt))) {
            throw new LogicException('A drift does not end on its last mark.');
        }
    } catch (TravelExceptionInterface) {
    }
});
$config->setMaxLen(800);
