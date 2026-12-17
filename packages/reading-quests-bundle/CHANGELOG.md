# Changelog

All notable changes to `tilttek/reading-quests-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.0-alpha: `Domain\Repository\ReadingRepository` gains `atomically()`, which every repository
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
