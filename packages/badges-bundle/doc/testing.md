# Testing

## The bundle's tests

`tests/Unit` checks the configuration and the services, the tables and the schema listener, the four DBAL stores on
SQLite in memory against the same contracts as the library's stores, the events, the Twig functions, the credentials,
the privacy module and the commands. `tests/Functional` boots an application — FrameworkBundle, DoctrineBundle on
SQLite, TwigBundle, the privacy bundle, the journal of activity, `phil/open-badges-bundle` — that earns, withdraws,
shows, renders, issues, exports and erases.

```sh
vendor/bin/phpunit
```

`tests/Benchmark/ProjectionBench.php` measures the projection of `tilttek/badges` on the Doctrine stores over SQLite in
memory: one recorded activity, and `deliver()` alone — the two statements that read the awards whose notice is due —, on
a table of 1 000 and 10 000 awards.

`phil/open-badges-bundle` and `phil/privacy-bundle` are optional integrations, not installed with the bundle: their
tests, and their bundles in the test application, are skipped with their reason when they are missing, and a test checks
that no privacy module is registered then.

Every mutant Infection makes of the bundle's code is killed by a test: the bar is 100 % of covered mutants.

## Testing an application that awards badges

Set `store: memory` in the test environment, record activities in the `Journal` and assert on `Badges`; listen to
`BadgeAwarded` to check a notification.

## The migration of the collation

`ServerBadgesTablesCollationTestCase` creates the tables of the version before on MySQL and PostgreSQL, writes two rows
in each, brings them to the tables of the schema listener, and checks that every row is kept, that nothing is left to
migrate and that identifiers which differ by case or accents are written beside them. The URLs are read from
`TILTTEK_BADGES_TEST_MYSQL_URL` and `TILTTEK_BADGES_TEST_POSTGRESQL_URL`, else from `PHIL_TEST_MYSQL_URL` and
`PHIL_TEST_POSTGRESQL_URL`; without them, the tests are skipped.
