<!-- phil-dev source-sha256=0a6e770e92831d4bdd7db74af9e3d3a67645432d16a586341d2d29d1b10dc90c -->
# Tests

## Les tests du bundle

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

Les tests unitaires couvrent `GameDesk` — chaque coup, les écrans informés, les résultats, les expirations une fois
chacune, le classement et ses bornes —, les magasins en mémoire et sur SQLite par les mêmes scénarios, le verrou et
l'ordre des réservations, les réservations sur `phil/reservation` dans la base de données, la configuration et les
services qu'elle branche, Mercure et les abonnements, l'horaire, son *handler* et la commande, le module de vie privée,
les tables, l'écouteur de schéma et les fonctions Twig. Les tests fonctionnels démarrent une petite application —
FrameworkBundle, DoctrineBundle sur SQLite, TwigBundle et les composants Twig, un hub qui enregistre ce qu'on lui donne,
les recettes du kit PHIL UX copiées là où `ux:install` les met — et pilotent la console avec et sans JavaScript, l'écran
d'indices et sa célébration, le consentement et le classement ; ils sont ignorés quand le kit PHIL UX n'est ni à côté du
monodépôt ni installé.

## Tester une application

Gardez tout en mémoire, remis à zéro entre deux requêtes :

```yaml
when@test:
    tilttek_escape_room:
        store: memory
        mercure: false
```

et donnez aux services une horloge qui ne bouge pas — `clock` comme un `Symfony\Component\Clock\MockClock` —, de sorte
que `$clock->sleep(3_600)` mène une minuterie à sa fin avant `GameDesk::expireDue()`.

## La migration de la collation

`ServerEscapeRoomTablesCollationTestCase` crée les tables de la version précédente sur MySQL et PostgreSQL, écrit des
lignes dans chacune, les amène aux tables de l'écouteur de schéma, et vérifie que chaque ligne est gardée, qu'il ne
reste rien à migrer et que des identifiants qui diffèrent par la casse ou les accents restent séparés.
`FinalSpacesTestCase` fait de même pour des identifiants qui diffèrent par des espaces finales, sur MySQL et sur SQLite.
Les URL sont lues dans `TILTTEK_ESCAPE_ROOM_TEST_MYSQL_URL` et `TILTTEK_ESCAPE_ROOM_TEST_POSTGRESQL_URL`, sinon dans
`PHIL_TEST_MYSQL_URL` et `PHIL_TEST_POSTGRESQL_URL` ; sans elles, les tests sont sautés.
