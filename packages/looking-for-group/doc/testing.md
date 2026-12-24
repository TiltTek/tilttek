# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network. It compares weeks across time
zones — a slot wrapped past either end of the week, a summer time in one zone only, a half-hour offset, slots that
cover a minute twice —, reads the stores in memory one by one and many at once, and takes each bound of the values at
its last allowed value and at the first refused one. In the monorepo, Infection holds the package at 100 % of covered
mutants.

## The fuzz target

`tests/Fuzz/announcement.php` splits its input into a title, an area and an application message: an announcement and a
message, or the exceptions of the library and of `phil/listings`. The body always encodes as JSON within Discord's
limits, pings no one and ends with its link. `composer fuzz` runs it from the corpus under `tests/Fuzz/corpus`.

The fuzz target on a search and the benchmark of the hot path are in `tilttek/looking-for-group-bundle`, with the
search they exercise.
