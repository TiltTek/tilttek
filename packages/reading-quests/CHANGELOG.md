# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/reading-quests` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.1-alpha.

### Changed

- Requires `tilttek/quests` 0.6, the minor version its main branch opens, and no earlier one.
- Accepts `tilttek/activity` 0.2, the minor version its main branch opens, as well as 0.1.

## 0.2.0-alpha - 2026-12-26

`ReadingUpdate` takes the `ReadingTotal` of the reading as its second argument, and the idempotency key of `book.read`
names the unit and the total. An application that calls `ReadingRecorder` itself stores `ReadingUpdate::$total` with the
progress and passes it back.

### Added

- `ReadingTotal`, what the whole book counts for one reading, given by `ReadingMeasure::of()` and
  `ReadingUpdate::$total`; `ReadingRecorder::record()` and `ReadingActivities::between()` take it back.

### Fixed

- A page count lowered, a document shortened or a reading speed raised while a book was being read could make a later
  step reach an amount already in the journal with another gain: the journal refused it at every attempt, and the
  reader could never finish. Without the refusal, the total mixed two measures. A reading is counted to its end on the
  total it started with.

## 0.1.2-alpha - 2026-12-18

### Security

- `ReadingRecorder::record()` and the documentation of recording ask the application to write the journal and the
  progress in one transaction: a progress refused at its version otherwise leaves the credit of its step in the journal
  (audit T-59).
- Requires `tilttek/quests` 0.5.1-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.1-alpha - 2026-12-16

### Changed

- Requires `tilttek/quests` 0.4, the minor version published on 2026-12-15, and no earlier one.

### Security

- Requires `tilttek/quests` 0.5.0-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.0-alpha - 2026-12-02

### Added

- `Book`: a document as the quests see it, by the identifier of its `Document`, with an optional page count of 1 to
  100 000 and up to 15 facts — booleans, integers or strings of at most 100 bytes — copied into its activities; the
  fact `unit` reserved.
- `BookShelfInterface` and `InMemoryBookShelf`: up to 100 000 books found by identifier, each once, built from objects
  or from plain values that refuse an unknown key.
- `ReadingUnit` and `ReadingMeasure`: pages, or minutes at 1 to 100 000 characters a minute rounded up; the amount
  reached follows the furthest percent rounded down, and a complete reading counts the whole book.
- `ReadingVerbs`: `book.started`, `book.read` and `book.finished`, and the pattern `book.*`.
- `ReadingActivities`: one step of reading turned into its activities in order — started, the pages or minutes gained
  with their unit, finished —, the reader as member and `book:<identifier>` as object, keyed by a digest of the
  reader, the book and the reading number, from 1 to 1 000, so the same step counts once and a reading again counts
  again; nothing counted from the time on screen or from going back.
- `ReadingRecorder` and `ReadingUpdate`: a position recorded on the progress and its activities in the journal in one
  call, the journal written first, with the entries and the amount newly counted.
- `ReadingSteps`: the steps of `tilttek/quests` that open a book, finish books or read an amount of one unit, among the
  books whose facts match.
- `ReadingGoal`, `ReadingGoals` and `GoalProgress`: a reader's goal for a calendar year in the site's timezone, books
  finished or an amount read, its target changed without loss; what is done, what remains, the percent and an even
  pace through the year for the reader alone.
- The exceptions `InvalidReadingQuest` and `UnknownBook`, under `ReadingQuestsExceptionInterface`.
- A fuzz target of the shelf read from plain values, and a benchmark of one position of reading.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
