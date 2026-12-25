# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/session-scheduler` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.3.0-alpha.

### Changed

- `Contract\SessionStore` has a new method, `saveAll()`, which keeps a list of sessions, all or none, and
  `saveSeries()` takes the sessions its change touches as a second argument, kept with the series or not at all. A store
  of your own adds both, each in one transaction.
- `SessionScheduler::postpone()` moves every session or none: a conflict on one left those before it moved. It refuses,
  with a `ScheduleRefused`, to put two sessions at the same moment when the clocks change, and tells the observer of
  every session moved before it throws the observer's first exception.
- A member who leaves a series, or no longer runs a session, loses their reply to the sessions to come, and answers
  again if they return: `changeSeries()` and `substitute()` brought the former reply back. `Session::withRepliesOf()`
  keeps the replies of the members named.

### Fixed

- `SessionScheduler::plan()` skips an occurrence at which a session moved since starts, and `add()` and `reschedule()`
  refuse such a start: two sessions of a series, and their reminders, could fall at the same moment.
- `SessionScheduler::changeSeries()` refuses a new player who is the substitute game master of a session to come; a
  member named as both is asked and reminded once.
- `SessionScheduler::proposeReplacement()` no longer proposes the last day when a session starts later on it, and keeps
  the series' time of day after a day whose hour the clocks skip.
- The documentation says that the reminders are in the order they are due within a page only, and that a notice the
  observer failed on is not told again.
- The end of a session, the notice of an absence and the moment of a reminder count elapsed hours and minutes when the
  clocks change: they were an hour off that day.
- `SessionScheduler::postpone()` refuses, with a `ScheduleRefused`, to move more than 100 sessions, before any of them
  moves: it moved the first 100 and left the others, so that two sessions and their reminders could fall at the same
  moment.

## 0.2.0-alpha - 2026-12-18

### Added

- `ReminderPage` and `ReminderCursor`: a page of the reminders due in a window, and the session the read stopped at,
  where the next page starts.
- `SessionQuery::after()`, with `afterStart` and `afterSession`: a read that goes on after a session, by start then by
  identifier.
- `Contract\SessionStore::toRemind()`: the planned sessions whose reminder is due in a window, by start then by
  identifier, after a `ReminderCursor`; a store in a database joins each session to its series. A store of the
  application implements it. `Store\InMemorySessionStore` does.
- `Series::reminderDue()`: when the reminder of a session starting at a moment is due, or null for a series without
  one.

### Changed

- `SessionScheduler::reminders()` takes a last argument, a `ReminderCursor` or null, and returns a `ReminderPage`
  instead of a list: the scheduled task reads every page of its window, passing `next` back until it is null, before it
  moves to the next window.
- `reminders()` reads the sessions to remind from `SessionStore::toRemind()`: a page holds at most 1000 reminders,
  where it was read from at most 1000 planned sessions of every series, those without a reminder due included.
- `Contract\SessionStore::sessions()` honours `afterStart` and `afterSession`, and `countComing()` counts only the
  sessions the member still plays in or runs: a store of the application does both.

### Security

- The sessions of one series no longer push the reminders of another out of a window: `reminders()` read at most 1000
  planned sessions of every series, by start, before keeping those due, and the window then moved on without them. A
  game master planning many sessions in a shared store could silence the reminders of the other series. The reminders
  are now read in pages, with a cursor that the task exhausts before it moves its window (audit T-52).
- A former player's confirmations no longer take up their cap of upcoming sessions: once removed from a series, they
  could not answer its sessions any more, yet those still counted against `maxComing` in every other series. The
  sessions the member still plays in or runs are counted; a substitute keeps those they run (audit T-90).
- `changeSeries()` refuses a change whose version is not the one its game master was checked on, with
  `ScheduleConflict`: a change claiming the version a concurrent hand-over left could overwrite it, giving the series
  back to its former game master.

## 0.1.0-alpha - 2026-11-26

### Added

- `Series`: the schedule of a campaign — its first session in its time zone, an RFC 5545 rule read by
  `phil/recurrence`, its game master, up to 50 players, the minutes of a session, the quorum, the notice of an absence
  (24 hours by default) and one reminder or none — bounded and checked.
- `Session`, `SessionStatus` and `Reply`: one session, the occurrence it stands for, whether it is off calendar, its
  status, its substitute game master and the members' replies.
- `SessionScheduler`: create a series, and change it by its game master, who may hand it over; it keeps no state
  between calls and reads the time from a PSR-20 clock.
- `SessionScheduler::plan()`: the sessions of the rule's occurrences planned in batches of up to 100, idempotent, an
  occurrence already planned, rescheduled or cancelled never planned again.
- `SessionScheduler::add()`: a session at any start after now, marked off calendar when it is not an occurrence of the
  rule, never refused for it.
- `SessionScheduler::reschedule()` and `postpone()`: a session moved, or a session and every later one moved by the
  same days on their wall clock so that their spacing stays, the replies dropped.
- `SessionScheduler::cancel()`, `hold()` and `substitute()`: a session cancelled, held once started, or run by a
  substitute game master who is not a player.
- `SessionScheduler::confirm()` and `absent()`: a member coming or absent, an absence later than the notice recorded
  and marked late, the game master who runs the session absent, and an optional cap of upcoming sessions per member.
- The quorum: the game master told when absences bring the players below it and when it comes back, the session never
  cancelled on its own.
- `DateProposal`, `Contract\DateProposer`, `SessionScheduler::propose()` and `proposeReplacement()`: dates for a first
  session, or the free days at the series' time of day to replace one, put to the members.
- `Reminder` and `SessionScheduler::reminders()`: the reminders due in a window of up to 31 days, to the members not
  absent.
- `SessionQuery` and `SessionScheduler::sessions()`: the sessions of a series or of every series, in a window and a
  status, the earliest first.
- The events `SeriesCreated`, `SeriesChanged`, `DatesProposed`, `SessionPlanned`, `SessionRescheduled`,
  `SessionCancelled`, `SessionHeld`, `AttendanceConfirmed`, `AbsenceAnnounced`, `GameMasterAbsent`,
  `SubstituteAssigned`, `QuorumLost` and `QuorumRestored`, by identifiers only, told once to a
  `Contract\SessionObserver`.
- `Contract\SessionStore`, kept at a version, read by query and counting a member's sessions to come, and
  `Store\InMemorySessionStore` for tests.
- The exceptions `InvalidSchedule`, `ScheduleRefused`, `ScheduleNotFound` and `ScheduleConflict`, under
  `SchedulerException`.
- The adapter of a scheduling poll, documented.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
