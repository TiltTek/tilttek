# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Store the relief of a map | Keep `ReliefSettings::toArray()` with the map, and read it back with `ReliefSettings::fromArray()`. |
| Use altitudes drawn elsewhere | Give them to `HeightMap::fromRows()`, row by row. |
| Choose the profiles of a site | Build `ReliefSettings` with its own octaves; `broadRegions()` and `rugged()` are two examples. |
| Choose the rules of travel | Give `CostMap::fromTerrains()` the cost of each terrain, or no cost where nobody passes. |
| Translate a hint | Translate the value of `Compass`, `north-east` for example. |

The hash and the interpolation of the generator, the order in which a river picks between drops as large and a path
between hexagons as cheap, and the hash of `Spacing` are part of the contract: changing them would change every relief,
river, path and placement drawn from kept settings.
