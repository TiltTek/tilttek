<!-- phil-dev source-sha256=0071c06a2c09fdb2a1e7ac6f2eb7a36e57e34b219fdc8810a1522017b97362eb -->
# Tests

## Les tests du bundle

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

Les tests unitaires exécutent `DbalJournalStore` sur SQLite en mémoire : des entrées gardées et relues telles qu'elles
ont été données, chaque champ et chaque bloc compris, une heure de publication en UTC, un changement à sa version avec
ses blocs réécrits, un changement à une autre version, dans un autre journal ou d'une entrée inconnue refusé sans rien
garder, une seconde entrée neuve du même identifiant refusée, un rédacteur qui se heurte à une base verrouillée par un
autre rédacteur refusé, un journal lu dans l'ordre où ses entrées ont été gardées la première fois, une suppression à sa
version, le `Journal` de la bibliothèque sur le magasin, les pages des entrées d'un auteur, un auteur effacé avec ou sans
pseudonyme, et des lignes hors de leur forme refusées. Ils couvrent aussi les tables sur PostgreSQL, MySQL et MariaDB et
l'écouteur de schéma, la configuration et les services, l'observateur, et le module de vie privée, son effacement
vérifié dans les lignes brutes avec `AssertsRawErasure` de `phil/privacy-bundle`. Le test fonctionnel démarre une petite
application, écrit, publie, retire et exporte des entrées, entend leurs événements, et exporte et efface un membre par
le bundle de vie privée. Dans le monodépôt, Infection tient le bundle à 100 % des mutants couverts.

## Sur MySQL et PostgreSQL

`tests/Integration` fait passer `DbalJournalStore` par les mêmes tests sur MySQL 8.4 et PostgreSQL 17, les tables
recréées avant chaque test pour que la séquence des entrées reparte de 1. Un serveur vérifie ce que SQLite ne montre
pas : un bloc de 20 000 caractères de quatre octets gardé entier dans son `MEDIUMTEXT`, un titre de 150 caractères, des
identifiants de 128 qui ne diffèrent que par la casse tenus à part, et une seconde entrée neuve refusée par l'index
unique, sa transaction annulée sans rien garder. Une heure plus longue que sa colonne et un verrou armé à la demande restent
sur SQLite. Les serveurs sont ceux de `phil/dev-tools`, dans Docker ; les URL sont lues dans
`TILTTEK_JOURNAL_TEST_MYSQL_URL` et `TILTTEK_JOURNAL_TEST_POSTGRESQL_URL`, sinon dans `PHIL_TEST_MYSQL_URL` et
`PHIL_TEST_POSTGRESQL_URL`. Sans elles, la suite est sautée :

```sh
vendor/bin/phil-dev services up
vendor/bin/phil-dev services test -- packages/journal-bundle/tests/Integration
vendor/bin/phil-dev services down
```

## Le banc d'essai

`tests/Benchmark/DbalJournalStoreBench.php` mesure, sur SQLite en mémoire, une campagne de 1 000 entrées de 20 blocs :
une entrée lue, le journal entier lu, et un changement gardé. Les chiffres se trouvent dans
[Les entrées en base de données](database.md).

## Tester une application

Réglez `store: memory` dans l'environnement de test : les entrées vivent aussi longtemps que le conteneur, et aucune
table n'est nécessaire.

```yaml
when@test:
    tilttek_journal:
        store: memory
        knowledge_store: Tilttek\PlayerKnowledge\Store\InMemoryKnowledgeStore
```

Enregistrez `Tilttek\PlayerKnowledge\Store\InMemoryKnowledgeStore` comme service de l'environnement de test pour la
dernière ligne. Un écouteur des événements, ou une doublure de test de `JournalObserverInterface` aliasée dans
l'environnement de test, voit ce que le journal a annoncé.
