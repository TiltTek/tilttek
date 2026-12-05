# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network: the book is read from plain
values, the items live in the `InMemoryInventory` of `tilttek/crafting`, the crafts in `InMemoryJobStore`, and the
clock is the `MockClock` of `symfony/clock`. Scripted stores replay a cut and a concurrent request. The tests take each
bound at its last allowed value and at the first refused one. In the monorepo, Infection holds the package at 100 % of
covered mutants.

## Testing code that crafts

Build `LarpCrafter` on an `InMemoryInventory` with the items put in, an `InMemoryJobStore`, a dispatcher that records
the events and a clock that can be moved. Start a craft, move the clock past `readyAt`, collect, then read the events,
the inventory and the job.

## The fuzz target

`tests/Fuzz/larp-recipe-book.php` is the fuzz target of the book read from plain values: any JSON text gives a book or
`InvalidLarpCrafting`, never another error; a book written back reads back to the same book; and the rules of each
recipe name that recipe. `composer fuzz` runs it from the corpus under `tests/Fuzz/corpus`.

## The benchmark

`tests/Benchmark/LarpCrafterBench.php` measures a book of 1 000 recipes read with their rules, a timed craft of 500
items started and collected, the startable recipes of a book of 1 000, a craft read back from its stored form, and a
card signed and checked. `composer bench` runs it.
