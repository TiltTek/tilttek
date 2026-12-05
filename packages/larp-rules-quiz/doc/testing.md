# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network: the quizzes are built in code, the
progress lives in `InMemoryProgressStore`, the clock is the `MockClock` of `symfony/clock` and the draws use a seeded
`Mt19937` engine. The tests take each bound at its last allowed value and at the first refused one. In the monorepo,
Infection holds the package at 100 % of covered mutants.

## Testing code that runs the quiz

Build `RulesQuizzes` on an `InMemoryRulesQuizCatalog`, an `InMemoryProgressStore`, a dispatcher that records the events
and a clock that can be moved; give it a `Drawer` on a seeded randomizer to know the questions drawn. Answer each
question, then read the events, the result and the clearance.

## The fuzz target

`tests/Fuzz/rules-quiz.php` is the fuzz target of the quiz read from plain values: any JSON text gives a quiz or
`InvalidRulesQuiz`, never another error; every question read is found again under its identifier; and a draw holds
the count asked with every mandatory question. `composer fuzz` runs it from the corpus under `tests/Fuzz/corpus`.

## The benchmark

`tests/Benchmark/RulesQuizBench.php` measures the hot paths on the largest quiz, 500 questions on 250 topics drawing
100 with 10 mandatory: a draw against a memory of 250 topics, an attempt begun and answered through the service, and
a progress of 99 answers read back from its stored form. `composer bench` runs it.
