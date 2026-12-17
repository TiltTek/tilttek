<!-- phil-dev source-sha256=1fbcc71d8af000974a4007165a2de511dad7e0016d9f5439b42e57e9baa20033 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, tourne sans noyau ni réseau ; le magasin sur Doctrine DBAL est testé sur SQLite
en mémoire, course de deux premiers comptes d'une clé comprise. Dans le monodépôt, Infection tient le paquet à 100 %
des mutants couverts.

## Tester du code qui compte

Configurez `store: memory` dans l'environnement de test, ou construisez les services vous-même :

```php
use Symfony\Component\Clock\MockClock;
use Tilttek\PlayInsightsBundle\Application\PlayInsights;
use Tilttek\PlayInsightsBundle\Application\PlayRecorder;
use Tilttek\PlayInsightsBundle\Infrastructure\Memory\InMemoryTallyStore;

$store = new InMemoryTallyStore();
$recorder = new PlayRecorder($store, new MockClock('2026-12-10 12:00'), new DateTimeZone('UTC'));
$insights = new PlayInsights($store, new DateTimeZone('UTC'));
```
