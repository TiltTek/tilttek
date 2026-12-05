# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network: the screens live in
`Store\InMemoryScreenStore`, an index of the tests holds the entries it is given and records what it was asked, and an
observer of the tests records the events in order. The adapters are tested over real catalogues of
`tilttek/reference-tables` and `tilttek/conditions`. In the monorepo, Infection holds the package at 100 % of covered
mutants.

An application tests its own `ScreenStore` against the rules of [the store](extension-points.md#the-store): nothing
for an identifier never kept, a new screen kept once, a stale one refused when it is kept or deleted, the version raised
by one at each write, the panels read back in the order given with their placements, and the screens of a campaign
read by identifier up to the limit. It tests its own indexes for an entry present and an entry absent.

## Benchmarks

`tests/Benchmark/ScreenBench.php` measures, on the largest screen the library takes — 48 panels, two thirds of them
naming 64 tables or conditions, the rest 20 000 characters of rules, each placed after the one before —, the screen
viewed by its game master, a panel placed elsewhere and back through the service, and the whole screen checked and
ordered anew by one change. From the root of the monorepo:

```sh
composer bench
```
