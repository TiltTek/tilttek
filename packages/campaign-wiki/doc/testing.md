# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network: the pages live in
`Store\InMemoryWikiStore`, the secrets in the store in memory of `tilttek/player-knowledge`. The tests take each bound
at its last allowed value and at the first refused one. In the monorepo, Infection holds the package at 100 % of
covered mutants.

An application tests its own `WikiStoreInterface` against the rules of [the store](extension-points.md#the-store):
nothing for an identifier never kept, a new page kept once, a stale one refused on save and on delete, a page never
moved to another campaign, a name key held by another page refused, the names and mentions of a page following its
last save and erased with it, an appearance kept once by kind and reference, and every list in the order it was kept.

## The fuzz target

`tests/Fuzz/mentions.php` is the fuzz target of the mentions: any text is refused with the library's exceptions, when
it is not UTF-8, or cut into pieces that join back to the text, no two plain pieces in a row and none empty, each
mention with a key. `composer fuzz` runs it.

## Benchmarks

`tests/Benchmark/WikiBench.php` builds a wiki of 2 000 pages, each of 20 blocks mentioning five other pages, one block
in four behind a secret, then reads one page as a player who knows half the secrets, lists the pages that mention it,
and cuts a block of 20 000 characters into its mentions. On PHP 8.5 without an opcode cache, with the store of the
tests: the page in about 0.1 ms, "mentioned in" in about 1.1 ms, the long block in about 0.5 ms.
