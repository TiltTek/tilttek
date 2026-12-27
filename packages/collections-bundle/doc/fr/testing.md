<!-- phil-dev source-sha256=90946992bfc57ee7996b310f1c0c37ba6be563cebfa495a4a9a26809fbd0731f -->
# Tests

## Les tests du bundle

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

Les tests unitaires vérifient la configuration et les services, les tables et les valeurs d'une ligne, les cinq
stockages sur SQLite en mémoire par des copies des contrats de stockage de la bibliothèque, le catalogue dans la base de
données, les dates calculées, l'inventaire, l'apparence des dés, les événements, les commandes, les fonctions Twig et
le module de vie privée. Le test fonctionnel démarre une petite application — FrameworkBundle, DoctrineBundle sur
SQLite, TwigBundle, le bundle de vie privée et le journal d'activité. Il vérifie les tables dans le schéma généré,
l'objet du jour remis en direct, les événements, un paquet ouvert et vérifié, les gabarits rendus en anglais et en
français, les commandes et l'effacement d'un membre. Dans le monodépôt, Infection maintient le bundle à 100 % des
mutants couverts.

## Tester une application qui l'utilise

Fixez `store: memory` dans l'environnement de test pour garder les collections en mémoire, et remplacez le service
`clock` par une `MockClock` pour placer des activités sur un jour donné. Remplacez l'alias `SeedSource` par une source
de germes fixes pour savoir ce que tire un paquet.

## La migration de la collation

`ServerCollectionsTablesCollationTestCase` crée les tables de la version précédente sur MySQL et PostgreSQL, écrit des
lignes dans chacune, les amène aux tables de l'écouteur de schéma, et vérifie que chaque ligne est gardée, qu'il ne
reste rien à migrer et que des identifiants qui diffèrent par la casse ou les accents restent séparés.
`FinalSpacesTestCase` fait de même pour des identifiants qui diffèrent par des espaces finales, sur MySQL et sur SQLite.
Les URL sont lues dans `TILTTEK_COLLECTIONS_TEST_MYSQL_URL` et `TILTTEK_COLLECTIONS_TEST_POSTGRESQL_URL`, sinon dans
`PHIL_TEST_MYSQL_URL` et `PHIL_TEST_POSTGRESQL_URL` ; sans elles, les tests sont sautés.
