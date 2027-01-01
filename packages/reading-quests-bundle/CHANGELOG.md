# Changelog

All notable changes to `tilttek/reading-quests-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.4.1-alpha.

### Security

- Requires `tilttek/activity-bundle` 0.3.1-alpha, whose export of a member misses none of their latest entries; earlier
  versions are no longer accepted.

### Changed

- Accepts `tilttek/activity` 0.2, the minor version its main branch opens, as well as 0.1.
- The documentation says what to do with the positions still queued when a member is erased.

## 0.4.0-alpha - 2026-12-29

### Security

- On MySQL and MariaDB, the readings and the goals of a member are no longer read, replaced, exported or erased as those
  of a member whose identifier differs by final spaces only, which these databases ignore: the lengths are compared too.
  There is no migration.
- Requires `tilttek/activity-bundle` 0.3.0-alpha, its latest security release, whose migration is to be run on MySQL and
  MariaDB; earlier versions are no longer accepted.

### Changed

- **Breaking**: `ReadingTracker::record()` takes the number of the reading the position was made in, and refuses it with
  `StaleReading` once the book is being read again: a position sent late could finish the next reading. Give the page
  the number `current()` returns, and send it back with each position.

### Fixed

- A listener of `ReadingStarted` that failed kept `ReadingCompleted` from ever being dispatched when one position
  started and finished a book. Every event is tried, then the first exception is thrown again.
- The export of a reader's data gives the `unit` and the `total` of each reading, kept since 0.3.0-alpha but left out.
- The documented retry after `ReadingConflict` could take the reader's place back; it now reads the current reading
  first.
- The documentation says what becomes of a reading begun before 0.3.0-alpha, which has no total yet.

## 0.3.0-alpha - 2026-12-26

`tilttek_reading_progress` gains two nullable columns, `unit` and `total`: generate the migration and run it before the
new code (`doc/database.md`).

### Security

- The container does not compile when the activity journal and the readings are kept on two DBAL connections: the
  transaction of a position holds only one of them, and a refused reading left its credit in the journal. Give
  `tilttek_activity.connection` and `tilttek_reading_quests.connection` the same connection.

### Changed

- `StoredReading` holds the `ReadingTotal` its reading is counted on, and `withProgress()` takes it.
- Requires `tilttek/reading-quests` 0.2, and `tilttek/activity`, whose log the container is checked on.
- The development requirements accept `phil/privacy-bundle` 0.7, the minor version its main branch opens, as well as
  0.6.

### Fixed

- A page count lowered or a reading speed raised while a book was being read could keep its reader from ever finishing:
  the journal refused the last step at every attempt. A reading keeps the total it started with, and reading the book
  again takes the measure of the day.
- The documentation of the goals said that a goal kept its own unit after a change of measure: the journal adds the
  amounts of the year whatever their unit.

## 0.2.0-alpha - 2026-12-18

`Domain\Repository\ReadingRepository` gains `atomically()`, which every repository
implements.

### Security

- A position refused by `ReadingConflict` left its credit in the activity journal: `ReadingTracker::record()` wrote the
  journal, then the reading at its version, and a reading stored first by another request kept the step out of the
  progress but not out of the journal. The journal and the reading are now written in one transaction,
  `ReadingRepository::atomically()`, which `DbalReadingRepository` runs on its connection: a refused save undoes the
  activities of the step, when `tilttek/activity-bundle` keeps the journal on the same connection, as it does by
  default (audit T-59).
- Requires `tilttek/activity-bundle` 0.2.5-alpha, its latest security release; earlier versions are no longer accepted.
- Requires `tilttek/reading-quests` 0.1.2-alpha, its latest security release; earlier versions are no longer accepted.

### Added

- `Domain\Repository\ReadingRepository::atomically()`: a work run in one transaction with the saves of the
  repository; `InMemoryReadingRepository` runs it as is.

## 0.1.2-alpha - 2026-12-16

### Changed

- The development requirements take `phil/privacy-bundle` 0.6, the minor version published on 2026-12-11, and no earlier
  one.

### Security

- Requires `tilttek/activity-bundle` 0.2.4-alpha, its latest security release; earlier versions are no longer accepted.
- Requires `tilttek/reading-quests` 0.1.1-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.1-alpha - 2026-12-11

Tests and documentation only.

### Added

- `tests/Integration`: the contracts of the readings, the goals and the books on DBAL, on MySQL 8.4 and PostgreSQL 17,
  from `phil-dev services` or the URLs of `TILTTEK_READING_QUESTS_TEST_MYSQL_URL` and
  `TILTTEK_READING_QUESTS_TEST_POSTGRESQL_URL`, skipped without them.

## 0.1.0-alpha - 2026-12-02

### Added

- `TilttekReadingQuestsBundle` and the configuration `tilttek_reading_quests`: the store (`doctrine` or `memory`), the
  connection, the measure in pages or in minutes at 1 to 100 000 characters a minute, the completion percent from 1 to
  100, the timezone of the goals' years, the shelf from the configuration, the database or the application's service,
  and the kind of a reader erased; books, speed, timezone and kind checked when the container is compiled.
- `ReadingQuestsServices`: `ReadingRecorder` and `ReadingGoals` on the activity journal of `tilttek/activity-bundle`,
  `ReadingTracker` and `ReaderGoals` public; public aliases `ReadingRepository`, `GoalRepository` and
  `BookShelfInterface`.
- `ReadingTracker`: a position recorded in one call — the stored reading read, its activities recorded, the reading
  stored at its version, `ReadingStarted` and `ReadingCompleted` dispatched — at the server's clock; the current
  reading of a book, and a finished book read again under the next reading number.
- `ReaderGoals`: a reader's goal for a year, books finished or an amount in the unit of the site, replaced, removed and
  read from the journal.
- `StoredReading`, `ReadingRepository`, `GoalRepository` and `ReadingConflict`: a reading numbered 1 to 1 000 at a
  version, the repositories' contracts, and the conflict of a reading stored by another request first.
- `DbalReadingRepository`, `DbalGoalRepository` and `DbalBookShelf`: the readings at their version compared in the
  `UPDATE` itself, a lock or a reading taken turned into `ReadingConflict`; the goals and the books replaced in place;
  the facts of a book as JSON of one level, checked again when read.
- `InMemoryReadingRepository` and `InMemoryGoalRepository`, emptied by `kernel.reset`, for tests.
- `ReadingTables` and `ReadingSchemaListener`: `tilttek_reading_progress`, `tilttek_reading_goal` and, with the shelf in
  the database, `tilttek_reading_book`, with binary collation on MySQL and MariaDB, added to the ORM's schema.
- `ReadingPrivacy` for `phil/privacy-bundle`: a reader's readings and goals exported and erased.
- A Flex recipe, a benchmark of a position recorded with the reading in the database, unit and functional tests.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
