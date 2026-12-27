<!-- phil-dev source-sha256=a95b7cebf9f44f486ca2863e1a6d6aa42536e21ceac5b5697b55c5dfa8f15744 -->
# Tests

## Les tests du bundle

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

Les tests unitaires couvrent la configuration et les services qu'elle câble, les tables, les quatre stockages DBAL sur
SQLite par les contrats de la bibliothèque, les sujets, la diffusion vers un hub et les abonnements, les formulaires et
leurs conversions, le module de vie privée et la commande de purge. Les tests fonctionnels démarrent une petite
application — FrameworkBundle avec sessions, formulaires et CSRF, DoctrineBundle sur SQLite, TwigBundle et composants
Twig, le catalogue de `phil/content-warnings-bundle`, un hub qui enregistre ce qu'on lui donne, les recettes du kit PHIL
UX copiées là où les met `ux:install` — et parcourent les écrans : un lecteur refusé, un signal levé avec un simple
formulaire et depuis un script, un signal refusé, les réponses, la séance zéro et les étoiles et souhaits enregistrés et
refusés, et le meneur de jeu qui demande un point d'étape, marque des signaux comme vus et change les réglages. Ils sont
ignorés quand le répartiteur d'événements, une dépendance de développement, ou le kit PHIL UX est absent. Dans le
monodépôt, Infection maintient le bundle à 100 % des mutants couverts.

## Tester une application qui l'utilise

Configurez `store: memory` dans l'environnement de test, enregistrez un `TableAccess` que le test pilote, et une
`MockClock` comme service `clock`.

## La migration de la collation

`ServerTableSafetyTablesCollationTestCase` crée les tables de la version précédente sur MySQL et PostgreSQL, écrit deux
lignes dans chacune, les amène aux tables de l'écouteur de schéma, et vérifie que chaque ligne est gardée, qu'il ne
reste rien à migrer et que des identifiants qui diffèrent par la casse ou les accents s'écrivent à côté. Les URL sont
lues dans `TILTTEK_TABLE_SAFETY_TEST_MYSQL_URL` et `TILTTEK_TABLE_SAFETY_TEST_POSTGRESQL_URL`, sinon dans
`PHIL_TEST_MYSQL_URL` et `PHIL_TEST_POSTGRESQL_URL` ; sans elles, les tests sont sautés.
