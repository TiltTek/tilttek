# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network. It takes each bound of the values
at its last allowed value and its first refused one, runs an evening from the casting to the reveal, and checks what
the host, each guest and a stranger may see and do. In the monorepo, Infection holds the package at 100 % of covered
mutants.

## Testing code that uses the library

Use `Store\InMemoryMysteryStore`, and a small script of two or three characters over a few rounds.

## The fuzz target

`tests/Fuzz/party.php` takes a move from each group of three bytes of its input — cast, take a role back, start, open a
round, hand out a clue, accuse, reveal, cast a latecomer, replace a guest — as the host, a guest or a stranger: results
or the library's own exception, never another error. A refused move writes nothing, only the host moves the evening on,
a guest reads no part of their booklet beyond the round reached nor a clue meant for another character, a character is
played once, a newcomer inherits no accusation, and the solution stays hidden until the reveal. `composer fuzz` runs it
from the corpus under `tests/Fuzz/corpus`.
