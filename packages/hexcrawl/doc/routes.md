# Routes and traces

## Routes

`Route\Route` is the hexagons a party walks through, in order, each a neighbour of the one before: 1 to 10 000
hexagons. `length()` gives its steps.

## Climb and descent

`Route\Climb` sums the metres a route climbs and descends, each apart: two routes between the same places at the same
altitude may differ by a pass the party climbs and comes down from. `Climb::along()` reads the altitudes on a
`HeightMap`; `Climb::ofAltitudes()` takes the altitudes the game master declared, in order, −1 000 000 to 1 000 000
metres. Neither smooths them: the altitudes of a fictional map are exact.

```php
$pass = Climb::ofAltitudes([200, 350, 250, 300, 200]);
$pass->ascent;   // 200
$pass->descent;  // 200
```

## The cheapest path

`Route\CostMap` holds the rules of travel, written before the search: `CostMap::fromTerrains()` takes the terrains row
by row and what walking into a hexagon of each costs, 1 to 10 000. Nobody passes a terrain that has no cost.
`costOf()` gives the cost of a hexagon, `null` where nobody passes.

`Route\PathFinder::cheapest()` gives the `Path` that costs the least between two places, with its `route` and its
`cost`, or `null` when none joins them. A longer road wins over a marsh when it costs less:

```php
$map = CostMap::fromTerrains(OffsetLayout::OddRows, [
    ['road', 'road',  'road',  'road',  'road'],
    ['road', 'marsh', 'marsh', 'marsh', 'road'],
], ['road' => 1, 'marsh' => 5]);

$path = PathFinder::cheapest($map, new Axial(0, 1), new Axial(4, 1));
$path?->cost;            // 5, by the road; 16 straight through the marsh
$path?->route->length(); // 5 steps
```

The first hexagon costs nothing, and a party may leave a hexagon nobody walks into. Between two paths as cheap, the
hexagons reached first go first, in the order of the directions of `tilttek/grid`: the same map always gives the same
path. A path of more than 10 000 hexagons, possible in a maze on a very large map, is refused as a route would be.

The search is Dijkstra's algorithm. The rules for each means of transport, fatigue and hazards belong to
`tilttek/travel`: give this package the costs they lead to.

## Where a day of walking ends

`Route\Camp::after()` gives the camp of a party after a distance walked along its route, bend after bend, with a
`Place\MapScale` that says what a hexagon measures. It is the distance walked, not the cost of the terrain.

```php
$camp = Camp::after($route, 11_000, new MapScale(Orientation::Pointy, 2000));
$camp->hex;      // the last hexagon reached
$camp->index;    // 5, its index on the route
$camp->beyond;   // 1000 metres walked past its centre
$camp->left;     // 0; the metres left to walk when the route ends first
```

## Traces for the regional map

`Route\Trace` is a path drawn on the local map — a track, a river, a border —, 1 to 10 000 hexagons, each at most
1 024 from the origin on every axis. `simplified()` gives the indexes of the hexagons the regional map keeps, with the
Douglas-Peucker algorithm on the centres of the hexagons: the two ends of a section stay; when a hexagon lies farther
than the tolerance from the segment between them, the farthest stays and each side is simplified again. A hexagon whose
projection falls beyond an end is measured from that end.

The tolerance is in tenths of the distance between the centres of two neighbours, 0 to 1 000. The waypoints — a ford,
a stage — cut the trace into sections first, so the simplified trace passes through them whatever the tolerance.

```php
$track = new Trace($hexes);                    // 80 hexagons from the village to the abbey
$track->simplified(10, [$ford]);               // [0, $ford, 79]
$track->simplifiedHexes(10, [$ford]);          // the same, as hexagons
$track->hexes;                                 // the whole track, for the local map and its length
```

The distances compare in integers, without a square root: the simplified trace is the same on every machine.

In the worst case, the time grows with the square of the hexagons: 17.9 seconds for 10 000. Simplify a long trace in the
background, and set a lower bound for the traces members send: see [Long computations](long-computations.md).
