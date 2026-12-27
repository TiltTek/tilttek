# Testing

## The package's tests

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

The unit suite, under `tests/Unit`, runs without a kernel or a network; the store on Doctrine DBAL is tested on SQLite
in memory, the race of two first counts of a key included. In the monorepo, Infection holds the package at 100 % of
covered mutants.

## Testing code that counts

Configure `store: memory` in the test environment, or build the services yourself:

```php
use Symfony\Component\Clock\MockClock;
use Tilttek\PlayInsightsBundle\Application\PlayInsights;
use Tilttek\PlayInsightsBundle\Application\PlayRecorder;
use Tilttek\PlayInsightsBundle\Infrastructure\Memory\InMemoryTallyStore;

$store = new InMemoryTallyStore();
$recorder = new PlayRecorder($store, new MockClock('2026-12-10 12:00'), new DateTimeZone('UTC'));
$insights = new PlayInsights($store, new DateTimeZone('UTC'));
```

## The migration of the collation

`ServerPlayInsightsTablesCollationTestCase` creates the tables of the version before on MySQL and PostgreSQL, writes two
rows in each, brings them to the tables of the schema listener, and checks that every row is kept, that nothing is left
to migrate and that identifiers which differ by case or accents are written beside them. The URLs are read from
`TILTTEK_PLAY_INSIGHTS_TEST_MYSQL_URL` and `TILTTEK_PLAY_INSIGHTS_TEST_POSTGRESQL_URL`, else from `PHIL_TEST_MYSQL_URL`
and `PHIL_TEST_POSTGRESQL_URL`; without them, the tests are skipped.
