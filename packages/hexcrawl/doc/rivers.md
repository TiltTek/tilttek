# Rivers

## Down the steepest slope

`River\River::from()` runs a river from its source, a hexagon of land, down the steepest slope, hexagon after hexagon.
The six neighbours of a hexagon are all one step away, so the steepest slope is the largest drop; between drops as
large, the first neighbour in the order of the directions of `tilttek/grid` wins, so that the same map always gives the
same river. `River::steepestDescent()` gives the next hexagon from any hexagon, or `null` when none is lower.

```php
$river = River::from(Shoreline::atLevel($map, 0), new Axial(12, 4));

$river->hexes;   // from the source to where it stops
$river->end;     // RiverEnd::Sea, Pit, Flat or Edge
```

## Where a river stops

| `RiverEnd` | The last hexagon | What the game master does |
|---|---|---|
| `Sea` | Is at or below the sea level. | Nothing: the river reaches the sea. |
| `Pit` | Has six neighbours, all higher. | Places a lake or a sinkhole. |
| `Flat` | Has six neighbours, none lower, one as high. | Places a marsh, or lowers a hexagon. |
| `Edge` | Lies on the side of the map, with no lower neighbour on it. | Nothing: the river is taken to leave the map. |

A source at or below the sea level is refused.

## Crossings of a route

`River\Crossings::of()` lists the places where a `Route` steps from a hexagon off the river into a hexagon of the
river, each a `River\Crossing` with the hexagon, its index on the route and whether it is prepared — whether it is one
of the hexagons given where a bridge, a ford or a ferry is already written. `Crossings::unprepared()` keeps the others,
for the game master to say how each is made before the party sets out.

A route that follows the river for a while crosses it once; a route that starts on the river has not crossed it; a
route that loops over itself on dry land adds no crossing.
