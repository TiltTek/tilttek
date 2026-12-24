# Relief

## Settings kept with the map

`Relief\ReliefSettings` holds everything that gives a map its relief: the seed, the columns and rows, the
`OffsetLayout` of `tilttek/grid` that numbers its hexagons as the printed map does, the base altitude, and one to eight
`Relief\Octave`. An octave puts a hill every `wavelength` hexagons, up to `amplitude` metres high: a long wavelength
draws the large regions, a short one the details of the terrain.

```php
$settings = new ReliefSettings('vale-of-ash', 40, 30, OffsetLayout::OddRows, [new Octave(32, 600), new Octave(8, 120)]);

$kept = $settings->toArray();                     // a JSON-ready array, stored with the campaign map
$again = ReliefSettings::fromArray($kept);        // the same relief, drawn by another game master
$smoother = $settings->withOctave(1, new Octave(8, 40)); // finer details changed, the regions kept
```

Two profiles compare on the same seed: `ReliefSettings::broadRegions()` puts most of the height in one long wave,
`ReliefSettings::rugged()` spreads it over short ones.

| Value | Bounds |
|---|---|
| Seed | 1 to 64 bytes of valid UTF-8, so that JSON keeps it |
| Columns, rows | 1 to 512 |
| Octaves | 1 to 8 |
| Wavelength | 1 to 512 hexagons |
| Amplitude | 0 to 10 000 metres |
| Base altitude | −100 000 to 100 000 metres |

## The generator

`Relief\ReliefGenerator::generate()` gives the `HeightMap` of the settings. Each octave is value noise on the offset
grid of the map: a lattice point every `wavelength` columns and rows gets a height from 0 to `amplitude`, read from an
XXH3 hash of the seed, the place of the octave in the list and the point; a hexagon between lattice points gets their
bilinear interpolation, rounded half up. The altitude of a hexagon is the base altitude plus every octave.

Everything is in integers, so the same settings draw the same altitudes on every machine and every PHP version. An
octave of amplitude 0 adds nothing; changing one octave changes only its own share of each altitude. Another
amplitude scales the hills of an octave where they stand: at half the amplitude, each is about half as high. Another
wavelength draws the same hills farther apart or closer together. Two octaves of one relief, even of the same values,
draw two patterns, since the place in the list counts.

A map of 128 × 128 hexagons with three octaves is drawn in about a tenth of a second; one of 512 × 512 with eight
octaves takes 4.6 seconds: see [Long computations](long-computations.md).

## Height maps

`Relief\HeightMap` holds the altitude of every hexagon, in metres. `HeightMap::fromRows()` reads altitudes the game
master declared, −1 000 000 to 1 000 000 metres, row by row as the printed map numbers its hexagons; the generator
returns the same type.

| Method | Gives |
|---|---|
| `altitudeAt(Axial)` | The altitude of a hexagon; `InvalidMap` outside the map. |
| `contains(Axial)` | Whether a hexagon is on the map. |
| `neighborsOf(Axial)` | Its neighbours on the map, in the order of the directions of `tilttek/grid`. |
| `hexes()`, `altitudes()` | Every hexagon and every altitude, row by row. |

## The sea level

`Relief\Shoreline` sets the sea level of a height map: a hexagon is land when its altitude is above the level, sea at
or below it. `Shoreline::atLevel()` takes the level; `Shoreline::forLandShare()` takes the share of land, 0 to 100
percent, and finds the level whose land is nearest — without drawing the relief again, so that an archipelago and a
continent compare side by side before the places of the campaign are set.

Hexagons of the same altitude are all land or all sea: the share reached, `landShare()`, may differ from the one asked.
Between two levels as near the share asked, the one with more land wins.

```php
$archipelago = Shoreline::forLandShare($map, 25);
$continent = Shoreline::forLandShare($map, 70);
$continent->land();       // the land hexagons, row by row
```

## Belts of vegetation

`Relief\Belts` cuts a height map into belts, from the valleys to the summits. Each belt starts at its altitude,
included, and ends under the next one; the lowest has no altitude. `at()` gives the belt of a hexagon, `regions()` the
separate stretches of a belt: two summits that a pass keeps apart are two regions.

```php
$belts = new Belts($map, 'forest', ['alpine' => 800, 'rock' => 1400]);
$belts->at(new Axial(2, 0));   // 'alpine', from 800 to 1399 metres
$belts->regions('rock');       // one list of hexagons for each summit
```

The altitudes must rise from one belt to the next.

## The altitude of a place on a slope

`Relief\Facet` is the slope between three places of known altitude, for a map that has no more than those.
`altitudeAt()` gives the altitude of a place inside the triangle or on its sides, in proportion of its corners, to the
nearest metre.

```php
$slope = new Facet(new Axial(0, 0), 300, new Axial(3, 0), 600, new Axial(0, 3), 900);
$slope->altitudeAt(new Axial(1, 1));   // 600
```

A place outside the triangle is refused: nothing is known of the slope there. Three places in line make no slope and are
refused too.
