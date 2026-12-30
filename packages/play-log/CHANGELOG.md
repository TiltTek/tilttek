# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/play-log` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.3.0-alpha.

The [upgrade notes](UPGRADE.md) give the steps.

### Security

- A correction could give a play its members had confirmed to another group, which then read their names without their
  agreement. `PlayLog::correct()` now makes these seats wait again when the play goes from no group to a group, or from
  one group to another: the observer is told `SeatPending` and `SeatUnlinked`, and the play counts for the member again
  once they confirm. The seat of the member who recorded the play, and those `PlayerConsent` allows for the new group,
  stay confirmed. A play already moved to another group stays as it is.
- `PlayLog::confirm()` takes the version of the play the member was shown, and raises `PlayConflict` when the play is no
  longer at it: a confirmation could hold for a group given to the play after the member read it.
- An agreement given beforehand held for every group: a member who accepted the plays of one group was named to any
  other. It now holds for the group `PlayerConsent` is asked about.

### Changed

- **Breaking:** `Contract\PlayerConsent::allows()` takes a third argument, `?string $group`: the group of the play, or
  null when it has none. `PlayLog` gives it when it records a play and at each correction.

### Fixed

- The documentation keeps one play when `tilttek/game-night` sends the same one twice: its adapter reads
  `PlayedGame::$id`, new in 0.2.0-alpha.

## 0.2.1-alpha - 2026-12-26

### Security

- Requires `tilttek/game-catalog` 0.1.1-alpha, its latest security release; earlier versions are no longer accepted.

### Fixed

- The documentation keeps an activity journal in line with a play at every event: its recipe missed a correction of the
  game that keeps the same members, and a member taken off a play, then linked again.

## 0.2.0-alpha - 2026-12-18

A correction naming a member who declined their seat is refused, and a store reads
the new `PlayQueryKind::Declined`.

### Security

- A correction could give back a seat its member had declined: the member who recorded the play named them again, and
  the consent linked them at once, or their seat waited for them anew. `PlayLog::decline()` now keeps the member in
  `Play::$declined`, and a correction naming them is refused with `PlayRefused`, whatever the consent, until the
  member lifts their refusal with `PlayLog::lift()`; the refusals of a correction are those of the play kept, its own
  never read (audit T-67).

### Added

- `Play::$declined`, `Play::declinedBy()` and `Play::withDeclined()`: the members who declined their seat, who hold
  none and are given once; `Play::seenBy()` shows a reader other than the recorder only their own refusal.
- `PlayLog::lift()`: the member lifts their refusal; lifting a refusal not given changes nothing.
- `PlayQuery::declinedBy()` and `PlayQueryKind::Declined`: the plays where the member declined their seat.

### Changed

- `PlayLog::forget()` drops the refusals of the member after making their seats anonymous, within the same limit.

## 0.1.0-alpha - 2026-11-27

### Added

- `Play`: a game played once, its game of the catalogue, the member who recorded it, 1 to 100 seats, its result, and
  when known its date, minutes, group and place, bounded and checked; a date may stay unknown.
- `Seat`: a member or an anonymous player, with a score and whether they won; `Seat::members()` and `Seat::guests()`.
- `Result`: competitive, with the winners marked on the seats, a cooperative win, a cooperative loss, or unfinished.
- `PlayLog`: record, correct and delete a play by the member who recorded it, on a game of the catalogue that is not
  hidden; it keeps no state between calls.
- The seats linked to their members only once confirmed: the recorder's at once, another member's by
  `PlayLog::confirm()` or by a `Contract\PlayerConsent`, made anonymous by `PlayLog::decline()`; `Play::seenBy()`
  shows the seats not confirmed as anonymous to other readers.
- `PlayLog::forget()`: a member forgotten by batches, the plays they recorded deleted and their other seats made
  anonymous.
- `PlayQuery` and `PlayLog::plays()`: the plays of a member, waiting for a member, recorded by a member, or of a group,
  by game and period, the latest first, those whose date is unknown last.
- `PlayStatistics`, `Statistics`, `GameStatistics` and `PlayerStatistics`: the plays, wins, unfinished plays, minutes,
  games, members played with and h-index of a member or a group, computed when asked from at most 10 000 plays.
- The events `PlayRecorded`, `PlayCorrected`, `PlayDeleted`, `SeatLinked`, `SeatPending` and `SeatUnlinked`, by
  identifiers only, told once to a `Contract\PlayObserver`.
- `Contract\PlayStore`, kept at a version and read by query, and `Store\InMemoryPlayStore` for tests.
- The exceptions `InvalidPlay`, `PlayRefused`, `PlayNotFound` and `PlayConflict`, under `PlayLogException`.
- The adapters of a game night's play journal and of the catalogue's play history, documented.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
