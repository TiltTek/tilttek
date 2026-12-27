# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network, on a template of the tests that
holds a field of every type. The tests take each bound at its last allowed value and at the first refused one, read
every order both ways, and compare the HTML fragment character for character. In the monorepo, Infection holds the
package at 100 % of covered mutants.

## Testing code that prints sheets

Build a small template and a few characters, read `held()`, `groups()` and `sheets()` of a batch, and compare the
fragment of `HtmlSheets` with the one expected.

## The fuzz targets

`tests/Fuzz/template.php` reads the stored form of a template from any JSON text: a template or `InvalidLarpCharacters`,
never another error; a template written back reads back to the same form, and a character of it prints.
`tests/Fuzz/character.php` rebases the stored form of a character from any JSON text the same way, writes it back to the
same form, requirements of the template included, checks that a form read as it is loses nothing when rebased, and
prints both copies. `tests/Fuzz/resume.php` reads the stored form of a LARP résumé the same way, writes it back to the
same form, and checks that no reader but its owner reads a hidden record, or anything without consent. `composer fuzz`
runs them from the corpus under `tests/Fuzz/corpus`.

## The benchmark

`tests/Benchmark/LarpCharactersBench.php` measures, on 1 000 characters of a template of 60 fields, their stored forms
read back, rebased onto a newer template, a batch sorted and grouped, and the batch printed as HTML. `composer bench`
runs it.
