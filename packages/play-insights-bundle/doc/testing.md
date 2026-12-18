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
