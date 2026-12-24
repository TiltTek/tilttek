# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network. It takes each bound of the values
at its last allowed value and at the first refused one, reads the order of the advice for two seeds, and checks that
the English and the French built-in tips have the same identifiers, tags, moments and sources. In the monorepo,
Infection holds the package at 100 % of covered mutants.

## Testing code that shows advice

Build a small `TipBook` of your own rather than relying on the built-in tips, which may be rewritten. Give a fixed seed:
the same seed gives the same order. A tip that shares more tags than the others comes first whatever the seed.

## The fuzz target

`tests/Fuzz/situation.php` takes the moment and the limit from the first byte of its input, and a tag from each
following line: advice or `InvalidTip`, never another error. The advice holds at most the limit, each tip once, each
fitting the moment and sharing with the situation exactly the tags it reports, the tips sharing more tags first.
`composer fuzz` runs it from the corpus under `tests/Fuzz/corpus`.
