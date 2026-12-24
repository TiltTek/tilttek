# Exceptions

Every exception of the library implements `Exception\HexcrawlExceptionInterface`: catch it to catch them all. The
exceptions of `tilttek/grid`, for a coordinate beyond its bounds, implement its own `GridException`.

| Exception | Thrown when | Example message |
|---|---|---|
| `Exception\InvalidMap` | A setting is out of its bounds; the seed of a relief is not valid UTF-8; the array of settings or of an octave is not of its form; a relief has no octave at an index; a map has no row, rows of unequal length or more than 512 columns or rows; a hexagon is outside the map; a share of land is out of 0 to 100; a river source is at or below the sea level; a route is empty, longer than 10 000 hexagons or jumps over one; a trace is empty, too long or too far from the origin; a tolerance or a waypoint is out of its bounds; a cost, a distance, a scale or an altitude is out of its bounds; a border has fewer than 3 stones, more than 1 000, or two in a row on one hexagon; the altitudes of the belts do not rise, or a belt is unknown or named twice; the corners of a facet are in line, or a place is outside it; there is no relay; there are too many hamlets, relays, candidates, places wanted or tracks. Extends `InvalidArgumentException`. | `The columns of a map must be from 1 to 512, 513 given.` |
