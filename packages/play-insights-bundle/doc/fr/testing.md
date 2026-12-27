<!-- phil-dev source-sha256=56c713c93335b86d19e2bb802fa495c3730bfd3d8ba0271996dd87180a7fd5dd -->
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

## La migration de la collation

`ServerPlayInsightsTablesCollationTestCase` crée les tables de la version précédente sur MySQL et PostgreSQL, écrit deux
lignes dans chacune, les amène aux tables de l'écouteur de schéma, et vérifie que chaque ligne est gardée, qu'il ne
reste rien à migrer et que des identifiants qui diffèrent par la casse ou les accents s'écrivent à côté. Les URL sont
lues dans `TILTTEK_PLAY_INSIGHTS_TEST_MYSQL_URL` et `TILTTEK_PLAY_INSIGHTS_TEST_POSTGRESQL_URL`, sinon dans
`PHIL_TEST_MYSQL_URL` et `PHIL_TEST_POSTGRESQL_URL` ; sans elles, les tests sont sautés.
