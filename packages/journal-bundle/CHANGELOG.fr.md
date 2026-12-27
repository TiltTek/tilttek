<!-- phil-dev source-sha256=5deebd24d4ebae082bea8032aa682333df63980db56a63cff8dcf61ce0eaf248 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/journal-bundle` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.1-alpha.

### Sécurité

- Sur MySQL et MariaDB, les entrées d'un auteur ne sont plus exportées ni effacées avec celles d'un auteur dont
  l'identifiant ne diffère que par des espaces finales, que ces bases ignorent : les longueurs sont comparées aussi. Il
  n'y a pas de migration.

### Modifié

- Les dépendances de développement acceptent `phil/privacy-bundle` 0.7, la version mineure qu'ouvre sa branche
  principale, ainsi que 0.6.

## 0.2.0-alpha - 2026-12-16

L'export de `JournalPrivacy` laisse de côté les blocs derrière un secret et
leur champ `secret`, et `DbalJournalStore` peut refuser une lecture par `JournalConflict`. Elle exige `tilttek/journal`
0.2.0-alpha.

### Modifié

- Les dépendances de développement prennent `phil/privacy-bundle` 0.6, la version mineure publiée le 2026-12-11, et
  aucune plus ancienne.

### Sécurité

- `DbalJournalStore` lit chaque bloc avec la séquence et la version de son entrée, dans la même requête, et relit — trois
  fois au plus, `DbalJournalStore::READS` — quand les blocs appartiennent à une autre version que la ligne de l'entrée,
  puis lève `JournalConflict` : un changement gardé entre les deux requêtes d'une lecture ne joint plus le public de
  l'ancienne version aux blocs de la nouvelle, qu'un lecteur exclu par le nouveau public pourrait alors lire, sur une
  connexion qui ne donne pas d'instantané (audit T-65). `entry()`, `entries()` et `authoredBy()` lisent ainsi.
- L'export de `JournalPrivacy` laisse de côté tout bloc derrière un secret, avec son texte et sa source : le bundle ne
  sait pas ce que sait le membre, et le meneur de jeu peut cacher un bloc à l'auteur de son entrée (audit T-47). Le
  champ `secret` d'un bloc, toujours nul désormais, disparaît.
- Exige `tilttek/journal` 0.2.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.
- Exige `tilttek/player-knowledge` 0.2.0-alpha, sa dernière version de sécurité ; les versions antérieures ne sont plus
  acceptées.

## 0.1.1-alpha - 2026-12-11

Tests et documentation seulement.

### Ajouté

- `tests/Integration` : les tests de `DbalJournalStore` sur MySQL 8.4 et PostgreSQL 17, par `phil-dev services` ou les
  URL de `TILTTEK_JOURNAL_TEST_MYSQL_URL` et `TILTTEK_JOURNAL_TEST_POSTGRESQL_URL`, sautés sans elles ; le titre et le
  bloc les plus longs et des identifiants qui ne diffèrent que par la casse, gardés tels qu'ils ont été donnés.

## 0.1.0-alpha - 2026-12-02

### Ajouté

- `TilttekJournalBundle` et sa configuration `tilttek_journal` : le magasin, sa connexion, le magasin des secrets des
  campagnes, l'annuaire des pages, la source des événements de séance, la destination d'un lien exporté vers une page,
  et la façon d'effacer un membre ; un lien ou un genre de membre hors de sa forme refusé à la compilation du conteneur.
- `JournalServices` : `Journal`, `MarkdownExport` et, sur le magasin nommé, `Knowledge` définis d'après la
  configuration ; `JournalStoreInterface` et `JournalObserverInterface` en alias publics.
- `DbalJournalStore` : les entrées et leurs blocs sur une connexion Doctrine DBAL, un changement écrit à sa version
  comparée dans l'`UPDATE` même, une seconde entrée neuve d'un identifiant refusée par son index unique, un journal lu
  en deux requêtes dans l'ordre où ses entrées ont été gardées la première fois, une heure de publication gardée en UTC
  à la microseconde, une ligne hors de sa forme refusée ; `authoredBy()`, les pages des entrées d'un auteur, et
  `eraseAuthor()`.
- `JournalTables` et `JournalSchemaListener` : les tables `tilttek_journal_entry` et `tilttek_journal_block`, leurs
  identifiants comparés octet par octet sur MySQL et MariaDB et un texte de 20 000 caractères dans un `MEDIUMTEXT` là,
  ajoutées au schéma que l'ORM génère pour les migrations.
- `DispatchingObserver` : les événements du journal par le répartiteur d'événements de l'application.
- `JournalPrivacy`, avec `phil/privacy-bundle` : l'export de toutes les entrées qu'un membre a écrites, et leur
  effacement en une transaction, chaque entrée annoncée comme retirée ; avec `session_summaries: keep`, les résumés de
  séance publiés que tout lecteur voit gardés sous un pseudonyme, sans les blocs que seul leur auteur lisait.
- Une recette Symfony Flex, et un banc d'une entrée lue, d'un journal de 1 000 entrées lu et d'un changement gardé.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
