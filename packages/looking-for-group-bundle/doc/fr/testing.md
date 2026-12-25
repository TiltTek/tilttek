<!-- phil-dev source-sha256=a4943aed5aabc3afd266b45cc5cc2bf83e78007a796ad6c4013a4907e0ff74a1 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans serveur et sans réseau. Elle annonce et cherche par un
vrai `Matchmaking` de `phil/matchmaking-bundle`, avec ses magasins en mémoire et, de bout en bout, avec les magasins
« doctrine » des deux bundles dans une seule base SQLite en mémoire ; elle relit chaque valeur d'une annonce, refuse
chaque colonne d'une rangée que le bundle n'a pas écrite, met en panne chaque magasin et chaque écouteur au milieu d'une
écriture, et charge la configuration de chaque magasin. Dans le monodépôt, Infection maintient le paquet à 100 % des
mutants couverts.

La suite fonctionnelle, sous `tests/Functional`, démarre une petite application avec `phil/matchmaking-bundle` et
`phil/privacy-bundle` : une candidature refusée, la commande de purge, un export et un effacement. La suite
d'intégration, sous `tests/Integration`, fait tourner le magasin « doctrine » sur MySQL et PostgreSQL : donnez à
`TILTTEK_LOOKING_FOR_GROUP_TEST_MYSQL_URL` et à `TILTTEK_LOOKING_FOR_GROUP_TEST_POSTGRESQL_URL` des bases qu'elle peut
vider ; sans elles, elle est sautée.

## Tester du code qui cherche

Donnez à `LookingForGroup` une `Symfony\Component\Clock\MockClock` : les décalages des fuseaux sont ceux de la semaine
de l'horloge, et les annonces faites à une minute d'intervalle viennent de la plus récente à la plus ancienne.

## La cible de fuzz

`tests/Fuzz/looking-for-group-search.php` découpe son entrée en un jour, deux heures, un fuseau et des langues : une
recherche ou `InvalidPost`, jamais une autre erreur. Une disponibilité partage chaque minute de sa plage avec
elle-même, et chaque langue gardée est un choix que `phil/listings` accepte. `composer fuzz` la lance à partir du corpus
sous `tests/Fuzz/corpus`.

## Les bancs d'essai

`tests/Benchmark/LookingForGroupBench.php` mesure une recherche avec une disponibilité parmi 1 000 annonces en
mémoire, chacune avec une semaine de 28 plages ; `tests/Benchmark/PurgeBench.php`, la purge de 10 000 messages dans une
base SQLite. `composer bench` les lance.
