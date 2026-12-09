# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/journal-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.1-alpha.

Tests and documentation only.

### Added

- `tests/Integration`: the tests of `DbalJournalStore` on MySQL 8.4 and PostgreSQL 17, from `phil-dev services` or the
  URLs of `TILTTEK_JOURNAL_TEST_MYSQL_URL` and `TILTTEK_JOURNAL_TEST_POSTGRESQL_URL`, skipped without them; the longest
  title and block and identifiers that differ only by case, kept as they were given.

## 0.1.0-alpha - 2026-12-02

### Added

- `TilttekJournalBundle` and its configuration `tilttek_journal`: the store, its connection, the store of the
  campaigns' secrets, the directory of pages, the source of session events, where an exported link to a page leads,
  and how a member is erased; a link or a member kind out of its shape refused when the container is compiled.
- `JournalServices`: `Journal`, `MarkdownExport` and, on the store named, `Knowledge` defined from the configuration;
  `JournalStoreInterface` and `JournalObserverInterface` as public aliases.
- `DbalJournalStore`: the entries and their blocks on a Doctrine DBAL connection, a change written at its version
  compared in the `UPDATE` itself, a second new entry of an identifier refused by its unique index, a journal read in
  two queries in the order its entries were first kept, a publication time kept in UTC to the microsecond, a row out
  of its shape refused; `authoredBy()`, the pages of an author's entries, and `eraseAuthor()`.
- `JournalTables` and `JournalSchemaListener`: the tables `tilttek_journal_entry` and `tilttek_journal_block`, their
  identifiers compared byte by byte on MySQL and MariaDB and a text of 20 000 characters in a `MEDIUMTEXT` there, added
  to the schema the ORM generates for the migrations.
- `DispatchingObserver`: the events of the journal through the application's event dispatcher.
- `JournalPrivacy`, with `phil/privacy-bundle`: the export of every entry a member wrote, and their erasure in one
  transaction, each entry told as removed; with `session_summaries: keep`, the published session summaries every
  reader sees kept under a pseudonym, without the blocks only their author read.
- A Symfony Flex recipe, and a benchmark of an entry read, a journal of 1 000 entries read and a change saved.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
