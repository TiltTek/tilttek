<!-- phil-dev source-sha256=d5b0adcf123e19ac5d25c7bfd4dad89f7b928746a314d8e2d551dc59ebe80cae -->
# Tests

## Les tests du bundle

```sh
composer install
vendor/bin/phpunit --no-configuration tests
node --import ./tests/js/register.mjs --test 'tests/js/**/*.test.mjs'
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau : le résumé d'un jet
et ses bornes, la tour sur le journal et le journal en mémoire, le journal sur SQLite en mémoire, les relais immédiats
et par un bus, l'éditeur sur un hub qui garde ce qu'on lui donne, les abonnements et leur témoin, la route des entrées
manquées, la vue de la surcouche et la configuration. Le test fonctionnel démarre une petite application —
TilttekDiceBundle avec une pièce, Twig et TwigComponent en français, la recette `Card` du kit PHIL UX copiée là où
`ux:install` la met, et un hub qui garde ce qui est poussé — puis lance un jet, lit la route et dessine la surcouche.
Le contrôleur et ses scripts sont testés avec l'exécuteur de tests de Node, avec des doublures du hub, de la route et
de Stimulus. Dans le monodépôt, Infection maintient le paquet à 100 % des mutants couverts.

## Tester une application qui utilise une tour

Gardez le journal et le journal des dés en mémoire, et remplacez le hub par un hub qui garde ce qui est poussé :

```yaml
# config/packages/test/tilttek.yaml
tilttek_dice:
    store: memory
tilttek_dice_tower:
    store: memory
```

```php
final class RecordingHub implements Symfony\Component\Mercure\HubInterface
{
    /** @var list<Symfony\Component\Mercure\Update> */
    public array $updates = [];

    // getPublicUrl(), getFactory(), getProtocolVersion() and getCookieName() as the test needs them.

    public function publish(Symfony\Component\Mercure\Update $update): string
    {
        $this->updates[] = $update;

        return 'urn:uuid:'.count($this->updates);
    }
}
```

Les stockages en mémoire sont vidés entre deux requêtes du client de test, comme dans un *worker* : déposez les jets
dans la requête qui les lit, ou dans le même test avant la première requête.

## La migration de la collation

`ServerBinaryKeysTestCase` crée les tables de la version précédente sur MySQL et PostgreSQL, écrit des lignes dans
chacune, les amène aux tables de l'écouteur, et vérifie que chaque ligne est gardée, qu'il ne reste rien à migrer et que
des identifiants qui diffèrent par la casse ou les accents restent séparés. `FinalSpacesTestCase` fait de même pour des
identifiants qui diffèrent par des espaces finales, sur MySQL et sur SQLite. Les URL sont lues dans
`PHIL_TEST_MYSQL_URL` et `PHIL_TEST_POSTGRESQL_URL` ; sans elles, les tests sont sautés.
