<!-- phil-dev source-sha256=20f07384831986453c549aef08ea1fe17bf5a1f46ae5a9f9cf4b0736b794d818 -->
# Tests

## Les tests du bundle

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

Les tests unitaires font tourner les dépôts sur SQLite en mémoire et en mémoire, à travers un contrat chacun : une
lecture insérée à la version 1 et mise à jour à sa version, une version périmée ou une seconde insertion refusée sans
rien écrire, la dernière lecture étant le numéro le plus élevé quel que soit l'ordre dans lequel elles ont été gardées,
lecteurs et livres tenus à part ; objectifs gardés, remplacés et retirés ; livres gardés avec leurs faits, remplacés,
retirés, et lignes abîmées refusées. Un *middleware* tient lieu d'un autre processus : une table verrouillée devient
`ReadingConflict`, et un `UPDATE` qui ne signale aucune ligne remplace tout de même un objectif ou un livre. Ils
couvrent aussi `ReadingTracker` et `ReaderGoals` sur le journal de `tilttek/activity` en mémoire — positions gardées,
comptées une seule fois après un conflit, événements répartis, livres relus, objectifs lus —, les tables sur
PostgreSQL, MySQL et MariaDB et l'écouteur de schéma, la configuration et les services, et le module de vie privée. Le
test fonctionnel démarre une petite application, lit un livre jusqu'au bout puis de nouveau, entend ses événements,
atteint un objectif, et exporte puis efface un lecteur par le bundle de vie privée. Dans le monodépôt, Infection tient
le bundle à 100 % des mutants couverts.

## Sur MySQL et PostgreSQL

`tests/Integration` fait passer les trois magasins DBAL — lectures, objectifs et livres — par les mêmes contrats sur
MySQL 8.4 et PostgreSQL 17. Un serveur vérifie ce que SQLite ne montre pas : des lecteurs qui ne diffèrent que par la
casse tenus à part, une seconde insertion refusée par la clé primaire, et, sur MySQL, qui compte les lignes qu'un
`UPDATE` a changées plutôt que celles qu'il a trouvées, un objectif gardé de nouveau sans changement qui rencontre sa
propre ligne et la met à jour. Les tests du middleware restent sur SQLite. Les serveurs sont ceux de `phil/dev-tools`,
dans Docker ; les URL sont lues dans `TILTTEK_READING_QUESTS_TEST_MYSQL_URL` et
`TILTTEK_READING_QUESTS_TEST_POSTGRESQL_URL`, sinon dans `PHIL_TEST_MYSQL_URL` et `PHIL_TEST_POSTGRESQL_URL`. Sans
elles, la suite est sautée :

```sh
vendor/bin/phil-dev services up
vendor/bin/phil-dev services test -- packages/reading-quests-bundle/tests/Integration
vendor/bin/phil-dev services down
```

## Le banc d'essai

`tests/Benchmark/ReadingTrackerBench.php` mesure, sur SQLite en mémoire, une position enregistrée parmi 10 000 lectures
dans un livre de 2 000 blocs. Le chiffre est dans
[Les lectures en base de données](database.md#ce-que-coûte-une-position).

## Tester une application

Réglez `store: memory` dans l'environnement de test : les lectures et les objectifs vivent jusqu'à ce que le noyau les
réinitialise, et aucune table n'est nécessaire.

```yaml
when@test:
    tilttek_reading_quests:
        store: memory
```

Réglez aussi `tilttek_activity.store: memory` pour un journal en mémoire. Figez le service `clock` avec le `MockClock`
de Symfony pour tester le rythme d'un objectif à une date donnée.
