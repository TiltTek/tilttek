<!-- phil-dev source-sha256=ba6aea7dc28da67e7a05c728cf9a332605f09b468e17ba1f45d560be7a3b17c5 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/reading-quests-bundle` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.4.1-alpha.

### Sécurité

- Exige `tilttek/activity-bundle` 0.3.1-alpha, dont l'export d'un membre ne perd plus ses dernières entrées ; les versions
  antérieures ne sont plus acceptées.

### Modifié

- Accepte `tilttek/activity` 0.2, la version mineure qu'ouvre sa branche principale, ainsi que 0.1.
- La documentation dit quoi faire des positions encore en file quand un membre est effacé.

## 0.4.0-alpha - 2026-12-29

### Sécurité

- Sur MySQL et MariaDB, les lectures et les objectifs d'un membre ne sont plus lus, remplacés, exportés ni effacés comme
  ceux d'un membre dont l'identifiant ne diffère que par des espaces finales, que ces bases ignorent : les longueurs
  sont comparées aussi. Il n'y a pas de migration.
- Exige `tilttek/activity-bundle` 0.3.0-alpha, sa dernière version de sécurité, dont la migration est à exécuter sur
  MySQL et MariaDB ; les versions antérieures ne sont plus acceptées.

### Modifié

- **Rupture** : `ReadingTracker::record()` reçoit le numéro de la lecture où la position a été prise, et la refuse avec
  `StaleReading` si le livre est déjà relu : une position envoyée en retard pouvait terminer la lecture suivante. Donnez
  à la page le numéro que rend `current()`, et renvoyez-le avec chaque position.

### Corrigé

- Un écouteur de `ReadingStarted` en échec empêchait `ReadingCompleted` d'être réparti quand une même position
  commençait et terminait un livre. Chaque événement est essayé, puis la première exception est relancée.
- L'export des données d'un lecteur donne l'`unit` et le `total` de chaque lecture, gardés depuis la 0.3.0-alpha mais
  oubliés.
- La reprise conseillée après `ReadingConflict` pouvait faire reculer le lecteur ; elle relit maintenant la lecture en
  cours.
- La documentation dit ce que devient une lecture commencée avant la 0.3.0-alpha, qui n'a pas encore de total.

## 0.3.0-alpha - 2026-12-26

`tilttek_reading_progress` gagne deux colonnes qui acceptent null, `unit` et `total` : générez la migration et lancez-la
avant le nouveau code (`doc/fr/database.md`).

### Sécurité

- Le conteneur ne compile pas quand le journal d'activités et les lectures sont gardés sur deux connexions DBAL : la
  transaction d'une position n'en couvre qu'une, et une lecture refusée laissait son crédit dans le journal. Donnez la
  même connexion à `tilttek_activity.connection` et à `tilttek_reading_quests.connection`.

### Modifié

- `StoredReading` porte le `ReadingTotal` sur lequel sa lecture est comptée, et `withProgress()` le prend.
- Exige `tilttek/reading-quests` 0.2, et `tilttek/activity`, dont le journal sert à vérifier le conteneur.
- Les dépendances de développement acceptent `phil/privacy-bundle` 0.7, la version mineure qu'ouvre sa branche
  principale, ainsi que 0.6.

### Corrigé

- Un nombre de pages abaissé ou une vitesse de lecture relevée pendant la lecture d'un livre pouvait empêcher son
  lecteur de jamais finir : le journal refusait le dernier pas à chaque essai. Une lecture garde le total avec lequel
  elle a commencé, et relire le livre prend la mesure du jour.
- La documentation des objectifs disait qu'un objectif gardait son unité après un changement de mesure : le journal
  additionne les quantités de l'année, quelle que soit leur unité.

## 0.2.0-alpha - 2026-12-18

`Domain\Repository\ReadingRepository` gagne `atomically()`, que tout dépôt
implémente.

### Sécurité

- Une position refusée par `ReadingConflict` laissait son crédit dans le journal d'activité : `ReadingTracker::record()`
  écrivait le journal, puis la lecture à sa version, et une lecture gardée en premier par une autre requête laissait le
  pas hors de la progression, mais pas hors du journal. Le journal et la lecture sont maintenant écrits dans une même
  transaction, `ReadingRepository::atomically()`, que `DbalReadingRepository` fait sur sa connexion : une sauvegarde
  refusée défait les activités du pas, quand `tilttek/activity-bundle` garde le journal sur la même connexion, comme il
  le fait par défaut (audit T-59).
- Exige `tilttek/activity-bundle` 0.2.5-alpha, son dernier correctif de sécurité ; les versions antérieures ne sont plus
  acceptées.
- Exige `tilttek/reading-quests` 0.1.2-alpha, son dernier correctif de sécurité ; les versions antérieures ne sont plus
  acceptées.

### Ajouté

- `Domain\Repository\ReadingRepository::atomically()` : un travail fait dans une même transaction que les sauvegardes
  du dépôt ; `InMemoryReadingRepository` le fait tel quel.

## 0.1.2-alpha - 2026-12-16

### Modifié

- Les dépendances de développement prennent `phil/privacy-bundle` 0.6, la version mineure publiée le 2026-12-11, et
  aucune plus ancienne.

### Sécurité

- Exige `tilttek/activity-bundle` 0.2.4-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.
- Exige `tilttek/reading-quests` 0.1.1-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.1.1-alpha - 2026-12-11

Tests et documentation seulement.

### Ajouté

- `tests/Integration` : les contrats des lectures, des objectifs et des livres sur DBAL, sur MySQL 8.4 et PostgreSQL 17,
  par `phil-dev services` ou les URL de `TILTTEK_READING_QUESTS_TEST_MYSQL_URL` et
  `TILTTEK_READING_QUESTS_TEST_POSTGRESQL_URL`, sautés sans elles.

## 0.1.0-alpha - 2026-12-02

### Ajouté

- `TilttekReadingQuestsBundle` et sa configuration `tilttek_reading_quests` : le magasin (`doctrine` ou `memory`), la
  connexion, la mesure en pages ou en minutes à 1 à 100 000 caractères la minute, le pourcentage d'achèvement de 1 à
  100, le fuseau horaire des années des objectifs, l'étagère venue de la configuration, de la base de données ou du
  service de l'application, et le genre d'un lecteur effacé ; livres, vitesse, fuseau horaire et genre vérifiés à la
  compilation du conteneur.
- `ReadingQuestsServices` : `ReadingRecorder` et `ReadingGoals` sur le journal d'activités de `tilttek/activity-bundle`,
  `ReadingTracker` et `ReaderGoals` publics ; alias publics `ReadingRepository`, `GoalRepository` et
  `BookShelfInterface`.
- `ReadingTracker` : une position enregistrée en un seul appel — la lecture gardée lue, ses activités consignées, la
  lecture gardée à sa version, `ReadingStarted` et `ReadingCompleted` répartis — à l'heure du serveur ; la lecture
  courante d'un livre, et un livre terminé relu sous le numéro de lecture suivant.
- `ReaderGoals` : l'objectif d'un lecteur pour une année, livres terminés ou quantité dans l'unité du site, remplacé,
  retiré et lu d'après le journal.
- `StoredReading`, `ReadingRepository`, `GoalRepository` et `ReadingConflict` : une lecture numérotée de 1 à 1 000 à
  une version, les contrats des dépôts, et le conflit d'une lecture gardée d'abord par une autre requête.
- `DbalReadingRepository`, `DbalGoalRepository` et `DbalBookShelf` : les lectures à leur version comparée dans l'`UPDATE`
  même, un verrou ou une lecture prise transformé en `ReadingConflict` ; les objectifs et les livres remplacés sur
  place ; les faits d'un livre en JSON d'un seul niveau, revérifiés à la lecture.
- `InMemoryReadingRepository` et `InMemoryGoalRepository`, vidés par `kernel.reset`, pour les tests.
- `ReadingTables` et `ReadingSchemaListener` : `tilttek_reading_progress`, `tilttek_reading_goal` et, avec l'étagère en
  base de données, `tilttek_reading_book`, avec une collation binaire sur MySQL et MariaDB, ajoutées au schéma de
  l'ORM.
- `ReadingPrivacy` pour `phil/privacy-bundle` : les lectures et les objectifs d'un lecteur exportés et effacés.
- Une recette Flex, un banc d'essai d'une position enregistrée avec la lecture en base de données, des tests unitaires
  et fonctionnels.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
