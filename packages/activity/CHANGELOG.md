# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/activity` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.0-alpha.

### Added

- `Projection\ReplayedProjection`: a projection told when the replay of a rebuild is over.
- `Contract\ProjectionLock`, which `Projector` takes for each projection: two runs at the same moment no longer apply the
  same entries twice. A catch-up that finds another run under way applies nothing, and that run takes up its entries.
  `Projection\NoProjectionLock`, the default, keeps nobody out.

### Changed

- The documentation says what to do with the gestures still queued when a member is erased, and with one sent again whose
  object was that member, and to erase the journal before what was derived from it.

### Fixed

- `Projector::rebuild()` from a date no longer skips the entries the projection had not seen yet: a waiting cancellation,
  or an older activity written late, dated before that date was lost while the lag read 0. If you rebuilt a projection
  from a date while it was behind, rebuild it once in full.
- The moment of an activity and the bounds of a `Filter` are kept to the second, as the database does: the journal in
  memory gave other totals when they held a fraction.
- `LiveProjections` tries every projection before it lets the first failure through: one that kept failing held back all
  those after it.

## 0.1.3-alpha - 2026-12-29

### Fixed

- A rebuild stopped in its first batch — a crash, a deployment — left the projection emptied while its checkpoint stayed
  at the end of the journal: the lag read 0, and `Projector::catchUp()` handed nothing again, so that points, scores and
  progress stayed incomplete until another full rebuild. The lag now shows it, and the next catch-up finishes the
  rebuild, over the same period.
- A rebuild from a date stopped after its first batch was taken up without that date: the rules of today reached the
  activities from before it. A cancellation written meanwhile is still handed over, whatever the date of its activity.
- `Projector::rebuild()` asked while another rebuild is unfinished starts from the earlier of the two dates.

`Checkpoints` keeps two more names per projection rebuilt, of 38 characters at most, which start with `#`: a store of
your own accepts them. A rebuild stopped before this version leaves no trace: rebuild that projection once.

## 0.1.2-alpha - 2026-12-11

### Added

- `VerbRule` and `Source`: what the journal trusts of a verb — recorded by the server only, the default of every verb,
  or by an authenticated client too —, the bounds `min` and `max` of its quantity, and, for a `measure` whose readings
  only go up, the `maxStep` a reading may rise by. `Verbs` takes rules beside patterns, finds the most specific with
  `ruleFor()`, reads them from plain values in `of()` and writes them back with `toArray()`.
- `Exception\RefusedActivity`: a gesture its verb's rule refuses, before it is written.
- `Contract\OutOfPlay` and `OutOfPlayMembers`: the members who take no part in the game — staff, test accounts,
  robots —, named or answered by the application.
- `Log\ActivityLog::highestQuantity()`, implemented by `InMemoryActivityLog`: the highest quantity of the matching
  activities not cancelled, the last reading of a measure.
- `Appended::$inPlay`: whether the entry's member is in play.

### Changed

- `Journal::record()` takes the `Source` of the gesture, `Server` by default, and checks it and the quantity against
  the verb's rule; a client records only the verbs a rule entrusts it with.
- `Journal` and `Projector` take an `OutOfPlay`: the gestures of a member out of play are recorded, but no observer is
  told of them and no projection is handed them.
- `Log\ActivityLog` has a new method, `highestQuantity()`: a journal of the application's own implements it.
- `Verbs` keeps a pattern declared twice once.
- The documentation: the page on recording ends with a newline, and the lines of the French page on projections fit
  in 120 columns.

## 0.1.1-alpha - 2026-11-14

### Changed

- `Journal` hands the entry it found, when the same gesture is recorded or the same cancellation given again, to its
  observers that implement `ResumableObserver`: a request repeated after an observer failed makes up the failure.
- `LiveProjections` implements `ResumableObserver`: an entry handed again catches up the projections still before it,
  so a projection that failed in `live` mode no longer stays behind until the next entry.

### Added

- `Contract\ResumableObserver`: an observer that keeps a checkpoint, handed again, through `resume()`, an entry recorded
  or cancelled again under its key, which it takes up if it has not processed it.
- `Projector::behind()`: whether a projection's checkpoint is before a position.

## 0.1.0-alpha - 2026-11-11

### Added

- `Activity`: a member and an object as `phil/resource` references, a verb, a moment, a quantity from 1 to one
  billion and a context; `of()` from plain values, `sameGestureAs()` that leaves the moment out, `withoutObject()` and
  `toArray()`.
- `Verb`, `VerbPattern` and `Verbs`: verbs named by the application in dotted lower-case segments, patterns for one
  verb, a prefix (`game.*`) or every verb (`*`), and the declared verbs that refuse the others.
- `IdempotencyKey` and `Context`: the key that makes a gesture count once, without whitespace or control characters,
  and a few named facts about a gesture — integers, booleans and short strings, never a member's text —, sorted.
- `Entry` with `EntryKind`, `Appended`, `Totals` and `Erasure`: the lines of the journal at positions that only grow,
  recorded or cancelled, and what recording, counting and erasing returned.
- `Filter`: activities by member, verbs, object and period, `since` included and `until` excluded.
- `ActivityLog` and `InMemoryActivityLog`: append once by key and refuse the key for another gesture, cancel once, find,
  read after a position in order, the position of the last entry kept, totals without the cancelled activities, and the
  erasure of a member that keeps others' gestures with their object forgotten; `Reading` checks the bounds of a read.
  `InMemoryActivityLog::reset()` empties the journal, for a long-running process.
- `Journal`: record, cancel, find, read, count and erase, entries stamped by a PSR-20 clock, declared verbs checked
  before recording, a gesture dated within a window around the clock — thirty days before and five minutes after by
  default, the past unbounded when asked —, and `JournalObserver`s told of each new entry.
- `Projection`, `Checkpoints`, `InMemoryCheckpoints`, `Projections` and `Projector`: derived state handed the entries it
  has not seen in batches, its checkpoint moved after each batch and past what its filter leaves out, a rebuild of the
  whole journal or of a period from the later of two starts, the lag of a projection, and names checked and unique.
  `InMemoryCheckpoints::reset()` brings the checkpoints back to zero.
- `LiveProjections`: an observer that catches up the projections that read each new entry.
- `ActivityException`, implemented by `InvalidActivity`, `IdempotencyConflict`, `UnknownVerb`, `UnknownProjection`
  and `InvalidProjection`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
