# Testing

## The bundle's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit tests run `DbalJournalStore` on SQLite in memory: entries kept and read back as they were given, every field
and block included, a publication time in UTC, a change at its version with its blocks written again, a change at
another version, in another journal or of an unknown entry refused with nothing kept, a second new entry of the same
identifier refused, a writer that meets a database another writer locked refused, a journal read in the order its
entries were first kept, a deletion at its version, the library's `Journal` on the store, the pages of an author's
entries, an author erased with or without a pseudonym, and rows out of their shape refused. They also cover the tables
on PostgreSQL, MySQL and MariaDB and the schema listener, the configuration and the services, the observer, and the
privacy module, its erasure checked in the raw rows with `AssertsRawErasure` of `phil/privacy-bundle`. The functional
test boots a small application, writes, publishes, withdraws and exports entries, hears their events, and exports and
erases a member through the privacy bundle. In the monorepo, Infection holds the bundle at 100 % of covered mutants.

## On MySQL and PostgreSQL

`tests/Integration` passes `DbalJournalStore` through the same tests on MySQL 8.4 and PostgreSQL 17, the tables
created again before each test so that the sequence of the entries starts at 1. A server checks what SQLite does not:
a block of 20 000 characters of four bytes kept whole in its `MEDIUMTEXT`, a title of 150 characters, identifiers of
128 that differ only by case kept apart, and a second new entry refused by the unique index, its transaction rolled
back with nothing kept. A time longer than its column and a lock armed on demand stay on SQLite. The servers are those of
`phil/dev-tools`, in Docker; the URLs are read from `TILTTEK_JOURNAL_TEST_MYSQL_URL` and
`TILTTEK_JOURNAL_TEST_POSTGRESQL_URL`, else from `PHIL_TEST_MYSQL_URL` and `PHIL_TEST_POSTGRESQL_URL`. Without them,
the suite is skipped:

```sh
vendor/bin/phil-dev services up
vendor/bin/phil-dev services test -- packages/journal-bundle/tests/Integration
vendor/bin/phil-dev services down
```

## The benchmark

`tests/Benchmark/DbalJournalStoreBench.php` measures, on SQLite in memory, a campaign of 1 000 entries of 20 blocks:
one entry read, the whole journal read, and a change saved. The figures are in
[The entries in the database](database.md).

## Testing an application

Set `store: memory` in the test environment: the entries live as long as the container, and no table is needed.

```yaml
when@test:
    tilttek_journal:
        store: memory
        knowledge_store: Tilttek\PlayerKnowledge\Store\InMemoryKnowledgeStore
```

Register `Tilttek\PlayerKnowledge\Store\InMemoryKnowledgeStore` as a service of the test environment for the last
line. A listener of the events, or a test double of `JournalObserverInterface` aliased in the test environment, sees
what the journal told.
