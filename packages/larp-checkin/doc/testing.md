# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network, on a game of four participants, a
rules quiz of two questions and the in-memory ledger of phil/checkin. The tests take each bound at its last allowed
value and at the first refused one, read each refusal of the stored forms from the start of its message, and check
with the bundle's own `CheckpointRules` that it admits exactly whom `EntryDesk` does not refuse. In the monorepo,
Infection holds the package at 100 % of covered mutants.

## Testing code that uses the library

Build an `InMemoryRoster`, the `RulesQuizzes` of tilttek/larp-rules-quiz on its in-memory stores, and the
`InMemoryCheckInLedger` of phil/checkin; append check-ins to the ledger and read `SiteRegister`, or evaluate a rulebook
with `CheckpointRules`.

## The fuzz target

`tests/Fuzz/entry-rules.php` reads the stored form of a rulebook from any JSON text: a rulebook or
`InvalidLarpCheckin`, never another error. A rulebook written back reads back to the same form, each rule parses for the
bundle, and each expression admits exactly the participants its refusals let through. `composer fuzz` runs it from the
corpus under `tests/Fuzz/corpus`.

## The benchmark

`tests/Benchmark/LarpCheckinBench.php` measures, on a game of 5 000 participants, half of them inside: a rulebook of
100 checkpoints of 20 factions read back, a credential judged at the gate by the bundle and explained by the desk, the
safety list, and the award of the game. `composer bench` runs it.
