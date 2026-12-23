# tilttek/travel

**Journeys, their durations and hazards.**

tilttek/travel is a plain PHP library. It cuts a route into stages, a day's march each, under a set of versioned
rules: how long the group moves in a day, what its pace does to its speed and fatigue, which hazards may strike it and
how often. What each terrain costs depends on the transport, so a pass may suit walkers and stop a wagon. A seed draws
the hazards and replays the very same journey, and the fictional time spent on the road is kept apart from the real
time the table takes to play it.

- **Stages cut from the real start**: the way back is cut from its own start, not read backwards from the way out, and
  the rest of a journey is planned again from where the group really stands.
- **Terrain costs by transport**: walkers, riders, wagons and boats each have their speed and their costs; a terrain
  a transport does not list is impassable; the quickest of several ways is picked for a transport.
- **Pace, fatigue and rations**: the pace the group chooses sets its speed, its fatigue and the chance of a hazard;
  fatigue slows the group; every stage counts the rations eaten and lost.
- **Hazards drawn from a seed**: each stage draws from its own generator, seeded by the rules, their version, the seed
  and the stage's number; the same seed replays the journey, and a later stage keeps its draw when an earlier one
  changes.
- **Hazard tables that remember**: a marker walks from cell to cell, one move a stage, as on a hex flower, so a storm
  tends to follow unsettled weather; the walk too is replayed by the seed, whatever the pace.
- **Versioned rules**: the rules carry an identifier and a version, kept by the journey with its seed; standard rules,
  terrains and transports to start with, tied to no published game.
- **Fictional and real time**: stages start and end in fictional minutes, with the days to move a calendar forward by;
  a log keeps the real time each stage was played at.
- **Around the journey**: the stretch two groups share, the detour to a spring, a voyage over the edge of the map kept as
  one leg, the time a tide leaves on an island, a wreck adrift from watch to watch.
- **No real place needed**: a journey counts whole metres along a route; its optional map is flat and invented, never
  latitudes and longitudes.
- **Exact and checked**: stages are cut in integer arithmetic only, at the same metre on every machine; bounded input;
  fuzzed.
- **Worker-safe**: immutable values, a stateless planner.

## Status

| Part | State |
|---|---|
| `Leg`, `Route`: a journey's stretches, reversed or taken from a position | Implemented and tested |
| `Transport`: speed and terrain costs, the quickest way | Implemented and tested |
| `Pace`, `PaceRule`, `Hazard`, `TravelRules`: the versioned rules | Implemented and tested |
| `HazardTable`, `HazardCell`: hazard tables that remember | Implemented and tested, fuzzed |
| `Planner`, `Journey`, `Stage`: the stages, their hazards and the rest of a journey | Implemented and tested, fuzzed |
| `TravelLog`: the stages played and their real time | Implemented and tested |
| `StandardRules`: rules, terrains and transports to start with | Implemented and tested |
| `Itinerary`, `SharedStretch`: the stretches two journeys share | Implemented and tested |
| `Map\`: tracks and detours, crossings over the edge of the map | Implemented and tested, fuzzed |
| `Sea\`: causeways and tides, drifting wrecks | Implemented and tested, fuzzed |
| The bundle: the calendar moved forward, the weather along the way | Not started |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [Journeys](doc/journeys.md) | Routes, transports, rules, stages, hazards, hazard tables, the seed and the two times. |
| [Maps, tides and drift](doc/geometry.md) | Shared stretches, detours, the edge of the map, tides and drifting wrecks. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and when it is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests and the fuzz targets. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/travel
```

```php
use Tilttek\Travel\Leg;
use Tilttek\Travel\Pace;
use Tilttek\Travel\Planner;
use Tilttek\Travel\Route;
use Tilttek\Travel\StandardRules;

$route = Route::of(new Leg(StandardRules::ROAD, 30_000), new Leg(StandardRules::FOREST, 40_000));
$planner = new Planner(StandardRules::rules());

$journey = $planner->plan($route, StandardRules::onFoot(), Pace::Normal, 'campaign-12', travellers: 4);

foreach ($journey->stages as $stage) {
    echo $stage->number, ': ', $stage->from, ' m to ', $stage->to, ' m', null === $stage->hazard ? '' : ', '.$stage->hazard->id, "\n";
}

echo $journey->days(), ' days, ', $journey->rations(), " rations\n";

$back = $planner->plan($route->reversed(), StandardRules::onFoot(), Pace::Normal, 'campaign-12-back', travellers: 4);
```

## Requirements

PHP 8.5 or later.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
