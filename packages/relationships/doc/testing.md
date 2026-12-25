# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel, a database or a network. It takes each bound of the values
at its last allowed value and its first refused one, explores one small campaign as the game master and as players
who know more or less, fixes the elements given to Cytoscape.js, and lets another writer reach the store between what the
service reads and what it writes. In the monorepo, Infection holds the package at 100 % of covered mutants.

## Testing code that reads relationships

Use `Store\InMemoryRelationshipStore`, and build a `KnowledgeSnapshot` of tilttek/player-knowledge directly: `true`
for the game master, or the secrets known, by identifier.

## The fuzz target

`tests/Fuzz/graph.php` takes the depth, the secrets the reader knows and the moment shown from the first byte of its
input, then a party, a link, a change, other secrets for a link, or the end of a link or a party from each group of three
bytes after it: a graph or the library's own exception, never another error. In the graph around a party as in the graph
of the campaign, every party shown is visible, every link joins two parties of the graph, is visible with both its ends
and has the attitude of the moment, and the graph keeps to its limit; every link around a party is in the graph of the
campaign. `composer fuzz` runs it from the corpus under `tests/Fuzz/corpus`.
