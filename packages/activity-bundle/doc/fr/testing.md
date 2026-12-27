<!-- phil-dev source-sha256=7af375498c7abc497e5ddaf76376140a20cf70c6f340f6150fca419a03089e10 -->
# Tests

## Les tests du bundle

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire exécute le journal et les points de reprise sur SQLite en mémoire — contrat du journal de la
bibliothèque compris. Elle vérifie l'instruction d'insertion de chaque plateforme, l'écouteur du schéma, les commandes,
le module de vie privée et les services que construit la configuration. La suite unitaire envoie aussi les messages des
projections à un bus qui les consigne et les traite deux fois. La suite fonctionnelle démarre une application avec
FrameworkBundle, DoctrineBundle sur SQLite et `phil/privacy-bundle`, une fois avec les projections en direct et une
fois avec les projections par Messenger sur un transport en mémoire. Dans le monodépôt, Infection maintient le bundle à
100 % des mutants couverts.

`phil/privacy-bundle` est une intégration facultative, non installée avec le bundle : ses tests, et son bundle dans
l'application de test, sont sautés avec leur raison quand il manque, et un test vérifie qu'aucun module de vie privée
n'est alors enregistré.

## Tester une application qui enregistre de l'activité

Fixez `store: memory` dans l'environnement de test pour garder le journal dans le processus, ou gardez `doctrine` sur
une base de données de test pour éprouver la véritable insertion. Relisez le journal par le service `Journal` :

```yaml
# config/packages/test/tilttek_activity.yaml
tilttek_activity:
    store: memory
```

## La migration de la collation

`ServerActivityTablesCollationTestCase` crée les tables de la version précédente sur MySQL et PostgreSQL, écrit des
lignes dans chacune, les amène aux tables de l'écouteur de schéma, et vérifie que chaque ligne est gardée, qu'il ne
reste rien à migrer et que des identifiants qui diffèrent par la casse ou les accents restent séparés.
`FinalSpacesTestCase` fait de même pour des identifiants qui diffèrent par des espaces finales, sur MySQL et sur SQLite.
Les URL sont lues dans `TILTTEK_ACTIVITY_TEST_MYSQL_URL` et `TILTTEK_ACTIVITY_TEST_POSTGRESQL_URL`, sinon dans
`PHIL_TEST_MYSQL_URL` et `PHIL_TEST_POSTGRESQL_URL` ; sans elles, les tests sont sautés.
