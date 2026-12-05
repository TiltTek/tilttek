# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network: the calendar of the tests has a
festival month in the leap years only, and the clock is the `MockClock` of `symfony/clock`. The tests take each bound at
its last allowed value and at the first refused one, and check that two entries of one row of a frieze never share a
day, in as few rows as the busiest day needs. In the monorepo, Infection holds the package at 100 % of covered mutants.

## Testing code that reveals entries

Build a `TimelineReader` on a `MockClock`, read `seenBy()` and `nextReveal()`, move the clock past the reveal, then read
`revealedSince()`.

## The fuzz targets

`tests/Fuzz/world-date.php` reads a world date from any text: a date or `InvalidLarpTimeline`, never another error; a
date written back reads back to the same date, and its days run forward. `tests/Fuzz/timeline.php` reads the stored
form of a timeline from any JSON text the same way, writes it back to the same form, and asks the status of each entry.
`composer fuzz` runs them from the corpus under `tests/Fuzz/corpus`.

## The benchmark

`tests/Benchmark/LarpTimelineBench.php` measures, on 10 000 entries of every precision and bound, the stored form read
back, the order of the world, what a player reads, the frieze of a century and the status of one entry. `composer bench`
runs it.
