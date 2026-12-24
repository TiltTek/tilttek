# Islands

## The islands of a map

`Island\Islands::of()` lists the islands of a `Relief\Shoreline`, in the order of their first hexagon, row by row. Move
the sea level and the same relief gives other islands: an isthmus under water cuts one in two.

```php
$islands = Islands::of(Shoreline::atLevel($map, 40));
\count($islands);                                               // for the legend of the map
$islands[0]->hexes;                                             // its hexagons, row by row

Islands::of(Shoreline::atLevel($map, 40), acrossCorners: true); // lands that face each other across a corner are one
```

Two lands that face each other across a corner, with water on both sides, are two islands. The game master who lets a
party pass there on foot asks for `acrossCorners`.

## Where to write the name

`anchor` is the hexagon farthest from the coast: always on the land, even when the island is a crescent whose middle is
a bay. `room` is the number of steps from there to the nearest hexagon off the island, 1 for a strip of land. Compare it
with the length of the name to choose between writing it on the island and beside it. A lake and the side of the map
count as coast.

## The coast and the lakes

`outlines()` gives the coast and `lakes()` the shore of each lake, so that a map drawn from the outlines shows the water
inside the island. An `Island\Outline` is a closed list of `Island\CoastSide`: a hexagon of the island and the direction,
0 to 5 as `Axial::neighbor()` takes it, of the water across the side.

| Case | Result |
|---|---|
| An island in a lake | Another island; the shore of the lake stays one line. |
| A bay open on the side of the map | Part of the coast, not a lake. |
| An island joined across corners | One coast for each of its parts. |
