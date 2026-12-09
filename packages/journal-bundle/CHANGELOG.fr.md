<!-- phil-dev source-sha256=f3db623f2e99af773ee2bae7688a583df5518302842c28ba5cc4baaf2c6a6ab9 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/journal-bundle` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.1.1-alpha.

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
