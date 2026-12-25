# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network. It takes each bound of the values
at its last allowed value and its first refused one, plays outings from their proposal to their report, lets another
writer save between a read and a write, and fixes what the game masters and the players read of the reports and the map.
In the monorepo, Infection holds the package at 100 % of covered mutants.

`tests/Unit/Store/WestMarchesStoreContractTestCase.php` holds what every store promises: copy it next to your own store,
and give it an empty one.

## Testing code that runs an open campaign

Use `Store\InMemoryWestMarchesStore`, and give each proposal, signup and report a fixed date.

## The fuzz target

`tests/Fuzz/marches.php` takes the limit of outings a game master holds from the first byte of its input, then an
action from each group of three bytes after it: results or the library's own exception, never another error. A character
is out on one open outing at most and only while active, a party stays within its size, neither it nor its waiting list
holds its game master nor a player twice, only an open outing has a waiting list, no game master holds more outings than
allowed nor any once they step back, the group keeps an active game master, a correction moves nothing already counted,
and the players read no secret of the map nor notes of a report. `composer fuzz` runs it from the corpus under
`tests/Fuzz/corpus`.
