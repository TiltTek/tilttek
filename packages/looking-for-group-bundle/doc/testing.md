# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a server or a network. It posts and searches through a real
`Matchmaking` of `phil/matchmaking-bundle`, with its stores in memory and, end to end, with the "doctrine" stores of
both bundles in one SQLite database in memory; it reads back every value of a post, refuses each column of a row the
bundle did not write, breaks each store and each listener halfway through a write, and loads the configuration of each
store. In the monorepo, Infection holds the package at 100 % of covered mutants.

The functional suite, under `tests/Functional`, boots a small application with `phil/matchmaking-bundle` and
`phil/privacy-bundle`: a declined application, the purge command, an export and an erasure. The integration suite, under
`tests/Integration`, runs the "doctrine" store on MySQL and PostgreSQL: set `TILTTEK_LOOKING_FOR_GROUP_TEST_MYSQL_URL` and
`TILTTEK_LOOKING_FOR_GROUP_TEST_POSTGRESQL_URL` to databases it may empty; without them, it is skipped.

## Testing code that searches

Give `LookingForGroup` a `Symfony\Component\Clock\MockClock`: the offsets of the time zones are those of the week of
the clock, and posts made a minute apart come newest first.

## The fuzz target

`tests/Fuzz/looking-for-group-search.php` splits its input into a day, two times, a time zone and languages: a search
or `InvalidPost`, never another error. An availability shares every minute of its slot with itself, and every language
kept is a choice `phil/listings` accepts. `composer fuzz` runs it from the corpus under `tests/Fuzz/corpus`.

## The benchmarks

`tests/Benchmark/LookingForGroupBench.php` measures a search with an availability among 1 000 posts in memory, each
with a week of 28 slots; `tests/Benchmark/PurgeBench.php`, the purge of 10 000 messages in an SQLite database.
`composer bench` runs them.
