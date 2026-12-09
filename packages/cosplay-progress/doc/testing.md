# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network, on a project of the tests — Aloy,
in three steps, on a budget of 450 CAD, for a convention in August — and the stash of its maker. The tests take each
bound at its last allowed value and at the first refused one, follow each step through every status, check that a
finished project refuses every change but three, and read each refusal of the stored forms from the start of its
message. In the monorepo, Infection holds the package at 100 % of covered mutants.

## Testing code that uses a project

Build a `Project` with `Project::start()` and a few steps, or read one from a stored form with `ProgressCodec`; pass
the instants yourself, as the library never reads the clock.

## The fuzz target

`tests/Fuzz/project.php` reads the stored form of a project, or of a stash when the form holds `materials`, from any
JSON text: a value or `InvalidCosplayProgress`, never another error. A form written back reads back to the same form;
the progress counts the steps, the timeline holds every photo in the order they were taken, and the photos of the steps
done are among them. `composer fuzz` runs it from the corpus under `tests/Fuzz/corpus`.

## The benchmark

`tests/Benchmark/CosplayProgressBench.php` measures, on a project of 200 steps of 50 photos each, 1 999 expenses and
1 999 uses of material: the stored form read back, one more expense, one step done, and the timeline of its 10 000
photos. `composer bench` runs it.
