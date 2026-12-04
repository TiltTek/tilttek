# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network: the systems, rules and tables are
built in code. The tests take each bound at its last allowed value and at the first refused one. In the monorepo,
Infection holds the package at 100 % of covered mutants.

## The fuzz target

`tests/Fuzz/answer-check.php` is the fuzz target of the answer check: any input, split at its first line break into a
typed and an expected answer, gives a verdict without an error; an exact verdict goes both ways, and a text holding a
letter or a digit is exact against itself. `composer fuzz` runs it.

## The benchmark

`tests/Benchmark/StudyBench.php` measures a deck of 10 000 cards, half of them reviewed and one in ten of those due:
building a session, comparing the deck with the fingerprints kept, and checking a typed answer of 200 characters
compared letter by letter. `composer bench` runs it.
