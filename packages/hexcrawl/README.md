# tilttek/hexcrawl

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/hexcrawl/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/hexcrawl)

**Generate the land of a hex crawl from a seed: relief, sea level and rivers, with the climbs and river crossings of
each route.**

tilttek/hexcrawl draws and reads the land of a map of hexagons. It draws a relief from a seed and a few octaves — broad
regions, fine details — whose settings are kept with the campaign map, so that another game master draws the same
relief again or changes one octave and keeps the rest. It sets the sea level by the share of land asked for, to compare
an archipelago and a continent on the same relief. It runs a river down the steepest slope to the sea, a basin, a flat
or the side of the map. On a route, it sums the metres climbed and descended, lists the river crossings still to
prepare, and simplifies a long trace for the regional map while keeping the ford the game master chose.

It also places what the party meets. It finds the cheapest path between two places, round a marsh when the road costs
less, and the hexagon where a day of walking ends. It tells the islands apart, with their coasts, their lakes and where
to write their names. It checks the border of a realm and finds the villages on a frontier. From a lookout it gives a
direction and nothing more; from a lighthouse, the hexagons it lights. It spreads sanctuaries over a map, gives each
hamlet its relay, and groups the tracks of a creature into zones of encounters.

Every computation is in integers: the same settings draw the same relief on every machine. The only exception is the
sector of a lighthouse, whose sines and cosines are rounded to a billionth before they multiply whole coordinates. The
coordinates are those of [`tilttek/grid`](https://github.com/TiltTek/grid). It is a plain PHP library without a database
or a framework.

## Status

| Part | State |
|---|---|
| `Relief\ReliefSettings`, `Relief\Octave`, `Relief\ReliefGenerator`: a relief from a seed, kept and drawn again | Implemented and tested |
| `Relief\HeightMap`: the altitudes of a map, generated or declared | Implemented and tested |
| `Relief\Shoreline`: the sea level by hand or by share of land | Implemented and tested |
| `River\River`, `River\Crossings`: rivers down the steepest slope, and the crossings of a route | Implemented and tested |
| `Route\Route`, `Route\Climb`: the climb and descent of a route | Implemented and tested |
| `Route\Trace`: a trace simplified for the regional map, through its waypoints | Implemented and tested |
| `Relief\Belts`, `Relief\Facet`: belts of vegetation, and the altitude of a place on a slope | Implemented and tested |
| `Route\CostMap`, `Route\PathFinder`, `Route\Camp`: the cheapest path, and where a day of walking ends | Implemented and tested |
| `Island\Islands`: the islands of a map, their coasts, lakes and names | Implemented and tested |
| `Border\Border`, `Border\Frontier`: borders that cross themselves, and villages on a frontier | Implemented and tested |
| `Place\Bearing`, `Place\Lighthouse`: the hint of a lookout, and the sector of a lighthouse | Implemented and tested |
| `Place\Relays`, `Place\Spacing`, `Place\EncounterZones`: relays, places kept apart, zones of encounters | Implemented and tested |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements and installing. |
| [Relief](doc/relief.md) | Settings, octaves, the generator, height maps, the sea level, belts of vegetation and facets. |
| [Rivers](doc/rivers.md) | Rivers down the steepest slope, where they stop, and the crossings of a route. |
| [Routes and traces](doc/routes.md) | Routes, their climb and descent, the cheapest path, camps, and traces simplified for the regional map. |
| [Islands](doc/islands.md) | The islands of a map, their coasts and lakes, and where to write their names. |
| [Borders](doc/borders.md) | Borders that cross themselves, the side a place lies on, and frontiers. |
| [Places](doc/places.md) | The scale of a map, lookouts, lighthouses, relays, places kept apart and zones of encounters. |
| [Long computations](doc/long-computations.md) | What takes seconds at the bounds, a long trace simplified in the background, and a lower bound for the traces members send. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and when it is stable. |
| [Exceptions](doc/exceptions.md) | `InvalidMap` and its messages. |
| [Testing](doc/testing.md) | The package's tests and its fuzz targets. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```php
use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\OffsetLayout;
use Tilttek\Hexcrawl\Relief\ReliefGenerator;
use Tilttek\Hexcrawl\Relief\ReliefSettings;
use Tilttek\Hexcrawl\Relief\Shoreline;
use Tilttek\Hexcrawl\River\Crossings;
use Tilttek\Hexcrawl\River\River;
use Tilttek\Hexcrawl\Route\Climb;
use Tilttek\Hexcrawl\Route\Route;

$settings = ReliefSettings::broadRegions('vale-of-ash', 40, 30, OffsetLayout::OddRows);
$kept = $settings->toArray();                              // stored with the campaign map
$map = new ReliefGenerator()->generate(ReliefSettings::fromArray($kept));

$coast = Shoreline::forLandShare($map, 60);                // a continent; 25 for an archipelago
$river = River::from($coast, new Axial(12, 4));            // down to the sea, a basin, a flat or the side
$route = new Route([new Axial(15, 5), new Axial(15, 4), new Axial(15, 3)]);
$bridge = new Axial(15, 4);

Climb::along($map, $route)->ascent;                        // the metres the party climbs on its route
Crossings::unprepared($route, $river, [$bridge]);          // where the game master still says how to cross
```

Simplifying a trace is quadratic in the worst case: 10 000 hexagons, the most `Route\Trace` takes, took 17.9 seconds.
Simplify a long trace in the background, and set a lower bound for the traces members send:
[Long computations](doc/long-computations.md) shows how with Symfony Messenger.

## Requirements

PHP 8.5 or later, and `tilttek/grid`.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
