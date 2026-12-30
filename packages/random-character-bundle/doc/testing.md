# Testing

## The tests of the package

```bash
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, covers the configuration, the documents and their cache, the labels, the languages and
the event.

The functional suite, under `tests/Functional`, covers a small application: the roll and its address, the refusals, the
limit, the sheet, the component and the command.

It also writes the examples of the README and of the installation page in an application, and rolls their character. In
the monorepo, Infection holds the package at 100 % of covered mutants.

## Testing your services

A seed gives the same character each time: open its address in a functional test, or roll it.

```php
$character = $roller->roll($catalogue->get('lanterns.wanderer'), 'a-seed');
```

Compare the shape of a character rather than its values, which change with a table. For `CharacterTaker`, check that a
visitor gets no button and is refused when the form is sent, and that pressing it twice makes one sheet.
