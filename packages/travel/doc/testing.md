# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network. It takes each bound of the values at
its last allowed value and its first refused one, plans the way out and the way back of the same trail, reads the stages
of a journey for a fixed seed, follows the walk of a hazard table, takes the
examples of the maps, the tides and the drift, and fixes the standard rules and transports. In the
monorepo, Infection holds the package at 100 % of covered mutants.

## Testing code that plans journeys

Build small rules of your own rather than relying on the standard ones, which may get a new version: a hazard chance of
0 or 100, one hazard, round speeds. Give a fixed seed: the same seed plans the same journey.

## The fuzz targets

`tests/Fuzz/journey.php` takes the transport, the pace and, from 128 up, a hazard table from the first byte of its
input, and a leg from each group of three bytes after it: a journey, `InvalidTravel` or `ImpassableTerrain`, never
another error. The stages follow one another without gap from the start of the route to its end, a stage of the rules
apart, only the last one arriving, none moving longer than the rules allow, each standing on a cell of the table under
one, its hazard that cell's or none; the same input replays the same journey.

`tests/Fuzz/geometry.php` reads its input as numbers of four bytes: a track and a place, a wrapped map, a causeway and a
drift, each a value or `InvalidTravel`. A detour leaves the track on it, at no greater distance than any of its points;
no stroke of a crossing leaves the map or goes the long way round; a visit is back before the sea; a drift ends on its
last mark.

`composer fuzz` runs both from the corpus under `tests/Fuzz/corpus`.
