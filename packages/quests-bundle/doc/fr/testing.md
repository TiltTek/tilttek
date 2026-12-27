<!-- phil-dev source-sha256=59aff001b36803ab4490e96d4f6e4676198f3859c0c21cda84a64173f064535a -->
# Tests

## Les tests du bundle

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire couvre la configuration et les services qu'elle enregistre, les tables et l'écouteur du schéma, les
quatre dépôts DBAL sur SQLite en mémoire par les contrats de dépôt de la bibliothèque, le catalogue en base de données,
les quêtes qui reviennent aux dates de l'almanach, les événements, les fonctions Twig, les commandes et le module de vie
privée. La suite fonctionnelle démarre une petite application (FrameworkBundle, DoctrineBundle sur SQLite, TwigBundle,
`phil/privacy-bundle`, `tilttek/activity-bundle` et ce bundle). Elle exécute de bout en bout les quêtes, un duel, une
quête qui revient, les gabarits, les commandes ainsi que l'exportation et l'effacement d'un membre. Elle est sautée là
où le répartiteur d'événements manque. Dans le monodépôt, Infection maintient le bundle à 100 % de mutants couverts.

Les insertions écrites une seule fois sont exécutées sur SQLite ; celles de PostgreSQL et de MySQL sont vérifiées par
leur texte.

## Tester une application qui l'utilise

Réglez `store: memory` dans l'environnement de test, enregistrez des activités par le journal, puis lisez `Quests` :

```yaml
when@test:
    tilttek_quests:
        store: memory
```

## La migration de la collation

`ServerQuestsTablesCollationTestCase` crée les tables de la version précédente sur MySQL et PostgreSQL, écrit deux
lignes dans chacune, les amène aux tables de l'écouteur de schéma, et vérifie que chaque ligne est gardée, qu'il ne
reste rien à migrer et que des identifiants qui diffèrent par la casse ou les accents s'écrivent à côté. Les URL sont
lues dans `TILTTEK_QUESTS_TEST_MYSQL_URL` et `TILTTEK_QUESTS_TEST_POSTGRESQL_URL`, sinon dans `PHIL_TEST_MYSQL_URL` et
`PHIL_TEST_POSTGRESQL_URL` ; sans elles, les tests sont sautés.
