<?php

declare(strict_types=1);

/*
 * The fuzz target of the planner, run by `phil-dev fuzz`: the first byte picks the transport and the pace, each group
 * of three bytes after it a leg (a terrain, then its metres). Any input gives a journey or the library's own
 * exception, never another error. The stages follow one another without gap from the start of the route to its end,
 * a stage of rules apart, only the last one arriving; the same input replays the same journey.
 */
use Tilttek\Travel\Exception\TravelExceptionInterface;
use Tilttek\Travel\Leg;
use Tilttek\Travel\Pace;
use Tilttek\Travel\Planner;
use Tilttek\Travel\Route;
use Tilttek\Travel\StandardRules;

require getenv('PHIL_DEV_AUTOLOAD');

/** @var PhpFuzzer\Config $config */
$config->setTarget(static function (string $input): void {
    if ('' === $input) {
        return;
    }

    $transports = StandardRules::transports();
    $transport = $transports[ord($input[0]) % count($transports)];
    $paces = Pace::cases();
    $pace = $paces[intdiv(ord($input[0]), count($transports)) % count($paces)];
    $legs = [];

    foreach (str_split(substr($input, 1), 3) as $chunk) {
        if (3 === strlen($chunk)) {
            $legs[] = new Leg(StandardRules::TERRAINS[ord($chunk[0]) % count(StandardRules::TERRAINS)], 1 + unpack('n', substr($chunk, 1))[1] * 10);
        }
    }

    $rules = StandardRules::rules();
    $planner = new Planner($rules);

    try {
        $route = new Route($legs);
        $journey = $planner->plan($route, $transport, $pace, $input, 3);
    } catch (TravelExceptionInterface) {
        return;
    }

    $position = 0;
    $startsAt = 0;

    foreach ($journey->stages as $index => $stage) {
        if ($stage->number !== $index + 1 || $stage->from !== $position || $stage->to < $stage->from || $stage->startsAt !== $startsAt) {
            throw new LogicException('A stage does not follow the one before it.');
        }

        if ($stage->arrives !== ($index === count($journey->stages) - 1) || $stage->endsAt > $stage->startsAt + $rules->stageMinutes) {
            throw new LogicException('A stage arrives before the end, or lasts longer than a stage.');
        }

        if ($stage->travelMinutes + $stage->delayMinutes > $rules->travelMinutes || $stage->fatigue < 0 || $stage->fatigue > 9) {
            throw new LogicException('A stage moves longer than the rules allow, or its fatigue is out of bounds.');
        }

        $position = $stage->to;
        $startsAt += $rules->stageMinutes;
    }

    if ($position !== $route->metres) {
        throw new LogicException('The journey does not reach the end of its route.');
    }

    if (serialize($journey) !== serialize($planner->plan($route, $transport, $pace, $input, 3))) {
        throw new LogicException('The same seed plans another journey.');
    }
});
$config->setMaxLen(1_200);
