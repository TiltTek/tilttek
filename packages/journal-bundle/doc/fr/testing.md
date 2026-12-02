<!-- phil-dev source-sha256=a6feb15db0b00d9a084d5bd7ea9833ea4d841c4e6cc1826de17b5bd0df6c3bec -->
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
