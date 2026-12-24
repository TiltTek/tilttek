# Places

## The scale of a map

`Place\MapScale` says how the hexagons of a map stand and what they measure, in metres between the centres of two
neighbours, 1 to 100 000. `OffsetLayout::orientation()` of `tilttek/grid` gives the orientation of a height map.
`isWithin()` tells whether two places are at most a distance apart as the crow flies, from centre to centre, the distance
included.

```php
$scale = new MapScale(OffsetLayout::OddRows->orientation(), 1000);
$scale->isWithin(new Axial(0, 0), new Axial(1, 1), 1733);   // true: √3 kilometres across a corner
```

Every place of this page is at most 1 024 from the origin on each axis.

## The hint of a lookout

`Place\Bearing::from()` gives the direction of a place from a lookout, the nearest of the eight winds of
`Place\Compass`, the top of the map being the north. It gives nothing else, so that the players' sheet reveals neither
the distance nor the hexagon. It gives `null` when the party stands on the place: the hint is over.

```php
Bearing::from($lookout, $tower, Orientation::Pointy);   // Compass::NorthEast; translate its value in the application
```

## The sector of a lighthouse

`Place\Lighthouse` lights a sector, clockwise from one heading to another in degrees from the north, up to its reach. The
two headings and the last metre are lit. The same heading twice lights the whole circle; a lighthouse whose light is out
reaches nothing.

```php
$lighthouse = new Lighthouse(new Axial(0, 0), from: 350, to: 10, metres: 2000);
$lighthouse->reaches($boat, $scale);
```

A headland that hides the light is not counted: `Axial::fieldOfView()` of `tilttek/grid` says what is in sight.

## The relay of each hamlet

`Place\Relays::nearest()` gives, for each hamlet, the index of its nearest relay, the first of the list when two are as
near. Up to 1 000 of each. The distance is as the crow flies: say so in the legend, since a ferry or a closed pass makes
the real journey longer.

## Places kept apart

`Place\Spacing::sites()` spreads remarkable places over the hexagons it is given, no two nearer than a distance. The
candidates are taken in the order of an XXH3 hash of the seed and their hexagon, each kept when it is far enough from
those kept before: the order they are given in does not count.

```php
$sanctuaries = Spacing::sites('vale-of-ash', $coast->land(), wanted: 6, metres: 10_000, scale: $scale);
\count($sanctuaries);   // fewer than 6 when the land is too small
```

Fewer places than asked is an answer, not an error: it says how many found room with this seed, not the most the map
could hold. Another seed may place one more.

## Zones of encounters

`Place\EncounterZones::from()` groups the tracks of a creature into zones. Three tracks, not in line and each within the
distance of the two others, make a triangle that covers every hexagon whose centre is inside it or on its sides;
triangles that share a hexagon make one zone. Two herds stay apart, with the valley between them free, where one outline
around all the tracks would cover it.

```php
$found = EncounterZones::from($tracks, metres: 2000, scale: $scale);
$found->zones[0]->hexes;    // each hexagon once, row by row
$found->zones[0]->tracks;   // the tracks on them
$found->alone;              // the tracks in no zone, to show too
```

It takes up to 60 tracks and a distance of up to 10 hexagons.
