# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network. It pins the altitudes of one set of
settings, so that a change of the generator shows; checks the interpolation against the lattice drawn at a wavelength of
1; takes the sea level at each tie between two shares; runs rivers to each of their four ends; and takes the
simplification of a trace at the last tolerance that keeps a hexagon and the first that drops it, beside a segment,
beyond each end and on a loop. It compares the hint of a lookout and the sector of a lighthouse with the angle computed
in floating point, hexagon by hexagon, and pins the path chosen between two as cheap and the places drawn from one seed.
Each bound of the values is taken at its last allowed value and at the first refused one. In the monorepo, Infection
holds the package at 100 % of covered mutants.

## Testing code that draws maps

Give the settings a fixed seed: the same settings draw the same altitudes. For a river or a share of land, declare a
small `HeightMap` with `fromRows()` rather than a generated one, so that the expected hexagons read off the test.

## The fuzz targets

`tests/Fuzz/trace.php` takes the tolerance from the first byte of its input, a waypoint from the second and the
hexagons from the following pairs: the indexes kept or `InvalidMap`, never another error. The indexes rise strictly
from the first hexagon to the last and keep the waypoint, and a larger tolerance never keeps more.

`tests/Fuzz/places.php` takes a place from the first two bytes and hexagons from the following pairs, and gives them to
`Border`, `Facet` and `EncounterZones`: a value or `InvalidMap`, never another error. A border walked the other way
keeps the side of the place and as many crossings, an altitude stays between those of its corners, and no track is lost.

`composer fuzz` runs both from the corpus under `tests/Fuzz/corpus`.
