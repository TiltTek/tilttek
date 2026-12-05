# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network: the coins and the points live in
the `InMemoryLedger` of `tilttek/points`, and the clock is the `MockClock` of `symfony/clock`. The matcher is compared
with an exhaustive search on 300 drawn cases. The tests take each bound at its last allowed value and at the first
refused one. In the monorepo, Infection holds the package at 100 % of covered mutants.

## Testing code that moves coins

Build `Economy` on an `InMemoryLedger`, a dispatcher that records the events and a clock that can be moved; mint, pay,
then read the balances, the statement and the events. Build `DonationDrive` on a `Points` of the same ledger.

## The fuzz targets

`tests/Fuzz/coin-system.php` reads a coin system from any JSON text: a system or `InvalidLarpEconomy`, never another
error; a system written back reads back to the same system, and an amount split into its coins is worth the amount.
`tests/Fuzz/pledge.php` reads the stored form of a pledge the same way, and writes it back to the same form.
`composer fuzz` runs them from the named seeds of `tests/Fuzz/corpus/<target>/`, the only inputs committed: those the
fuzzer finds, named by their MD5, stay out of git.

## The benchmark

`tests/Benchmark/LarpEconomyBench.php` measures the largest match — 200 pledges of 1 000 lots, 10 000 units —, a coin
system read and an amount split, coins struck then paid, and a pledge read back from its stored form. `composer bench`
runs it.
