# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network. It takes each bound of the values
at its last allowed value and its first refused one, refuses every control and bidirectional character, publishes
editions, reads them as different players, and checks what changed for each. In the monorepo, Infection holds the
package at 100 % of covered mutants.

## Testing code that uses the handbook

Use `Store\InMemoryHandbookStore`.

## The fuzz target

`tests/Fuzz/handbook.php` takes an action from each group of three bytes of its input — publish an edition whose first
section's body is those bytes, mark an edition read, forget a player — for one of three players: results or the
library's own exception, never another error. A refused change writes nothing, editions are numbered in turn, a player
never reads a section not meant for them, by a link or otherwise, the last read never moves back, and a change names
only a section the player read. `composer fuzz` runs it from the corpus under `tests/Fuzz/corpus`.
