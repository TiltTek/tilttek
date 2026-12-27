# Testing

## The bundle's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite covers the configuration and the services it registers, the tables and the schema listener, the four
DBAL stores on SQLite in memory through the library's store contracts, the catalog in the database, the quests that
come back at the almanac's dates, the events, the Twig functions, the commands and the privacy module. The functional
suite boots a small application — FrameworkBundle, DoctrineBundle on SQLite, TwigBundle, `phil/privacy-bundle`,
`tilttek/activity-bundle` and this bundle — and runs the quests, a duel, a quest that comes back, the templates, the
commands and a member's export and erasure end to end; it is skipped where the event dispatcher is missing. In the
monorepo, Infection holds the bundle at 100 % of covered mutants.

The insertions written once are run on SQLite; those of PostgreSQL and MySQL are checked by their text.

## Testing an application that uses it

Set `store: memory` in the test environment, record activities through the journal, and read `Quests`:

```yaml
when@test:
    tilttek_quests:
        store: memory
```

## The migration of the collation

`ServerQuestsTablesCollationTestCase` creates the tables of the version before on MySQL and PostgreSQL, writes two rows
in each, brings them to the tables of the schema listener, and checks that every row is kept, that nothing is left to
migrate and that identifiers which differ by case or accents are written beside them. The URLs are read from
`TILTTEK_QUESTS_TEST_MYSQL_URL` and `TILTTEK_QUESTS_TEST_POSTGRESQL_URL`, else from `PHIL_TEST_MYSQL_URL` and
`PHIL_TEST_POSTGRESQL_URL`; without them, the tests are skipped.
