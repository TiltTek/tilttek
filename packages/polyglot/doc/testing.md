# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network. It reads the words a character gets
of one sentence at several proficiencies, each draw at its last value missed and its first one got, checks at every
proficiency from 0 to 100 that a higher one gets every word a lower one gets, and takes each bound of the values at its
last allowed value and at the first refused one. In the monorepo, Infection holds the package at 100 % of covered
mutants.

## Testing code that shows messages

Give the message a fixed seed: the same seed gives the same words. Test a character with a proficiency of 0 and one of
100 for the two ends, which depend on no draw; for a partial proficiency, read the text once and keep it as the
expected value.

## The fuzz target

`tests/Fuzz/message.php` takes the proficiency from the first byte of its input and the content from the rest: a
comprehension or `InvalidLanguage`, never another error. The text keeps the length of the content, each of its
characters is the content's own or the glyph of an obscured word; at 0 it shows no letter nor digit, at 100 it is the
content. `composer fuzz` runs it from the corpus under `tests/Fuzz/corpus`.

## The benchmark

`tests/Benchmark/InterpreterBench.php` measures the longest message, 64 KiB of words, got in half by one character.
`composer bench` runs it.
