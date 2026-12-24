# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/hexcrawl` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.0-alpha.

### Added

- `Relief\ReliefSettings` and `Relief\Octave`: the seed, size, layout, base altitude and octaves of a relief, kept with
  the map by `toArray()` and `fromArray()`, one octave changed by `withOctave()`, and the profiles `broadRegions()` and
  `rugged()` to compare on one seed. The seed is UTF-8, so that the settings are always written in JSON.
- `Relief\ReliefGenerator`: value noise per octave, from an XXH3 hash, interpolated in integers, the same on every
  machine; another amplitude scales the hills of an octave where they stand.
- `Relief\HeightMap`: the altitudes of a map, generated or declared row by row, at most 1 000 000 metres from zero.
- `Relief\Shoreline`: the sea level set by hand or by the share of land, without drawing the relief again.
- `River\River` and `River\RiverEnd`: a river down the largest drop, the first direction winning a tie, to the sea, a
  basin, a flat or the side of the map.
- `River\Crossings` and `River\Crossing`: the river crossings of a route, with the bridges and fords already written.
- `Route\Route` and `Route\Climb`: the metres a route climbs and descends, each summed apart.
- `Route\Trace`: a trace simplified for the regional map by Douglas-Peucker in integers, through the waypoints kept.
- `Route\CostMap`, `Route\PathFinder` and `Route\Path`: the cost of walking into each terrain, written before the
  search, and the cheapest path between two places by Dijkstra's algorithm, the same between two paths as cheap.
- `Route\Camp`: the hexagon where a distance walked along a route ends.
- `Relief\Belts`: the belts of vegetation of a map and their separate stretches.
- `Relief\Facet`: the altitude of a place on the slope between three others.
- `Island\Islands`, `Island\Island`, `Island\Outline` and `Island\CoastSide`: the islands of a map, joined across
  corners or not, their coasts, the shores of their lakes, and where to write their names.
- `Border\Border`, `Border\BorderCrossing` and `Border\Side`: the places where a border crosses itself, and the side
  of it a place lies on.
- `Border\Frontier`: the realms whose borders pass through a village.
- `Place\MapScale`: the metres of a hexagon, and whether two places are within a distance as the crow flies.
- `Place\Bearing` and `Place\Compass`: the direction of a place from a lookout, never its distance.
- `Place\Lighthouse`: the hexagons a lighthouse lights, by its sector and its reach.
- `Place\Relays`: the nearest relay of each hamlet.
- `Place\Spacing`: places drawn from a seed, no two nearer than a distance.
- `Place\EncounterZones` and `Place\EncounterZone`: the zones that tracks lying close together cover.
- `Limits`, `Exception\InvalidMap` and `Exception\HexcrawlExceptionInterface`.
- The fuzz targets of the simplification of a trace and of the geometry of places.
- `doc/long-computations.md`: the time of each computation at its bounds, a long trace simplified in the background
  with Symfony Messenger, and a lower bound for the traces members send.
- The package skeleton, the documentation in `doc/` indexed by the README, and `CONTRIBUTING.md`, `SECURITY.md` and
  `CODE_OF_CONDUCT.md`, each with its French twin beside it.
