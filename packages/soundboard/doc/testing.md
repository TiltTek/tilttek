# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network. The ambiences and the shuffles
are tested with a seeded randomizer, and with gaps whose bounds are equal, so that every cue is known. In the
monorepo, Infection holds the package at 100 % of covered mutants.
