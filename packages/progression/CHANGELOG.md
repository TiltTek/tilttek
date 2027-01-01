# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/progression` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.6.1-alpha.

### Changed

- Accepts `tilttek/activity` 0.2, the minor version its main branch opens, as well as 0.1.

## 0.6.0-alpha - 2026-12-26

### Fixed

- A round of reminders, `Progression::remind()`, reads each member's reminder again just before it tells them, and
  passes the ones stopped, changed or erased since the round began. It then notes the unit told on the reminder still
  there, and no longer writes back the one read at the start: a reminder turned off, set to another time or erased
  during the round came back, even after the member was erased, and a member who had just turned it off was still told.

### Changed

- **Breaking for a store of the application**: `Store\StreakStore` gains `markReminded(Reminder $read, int $unit)`, which
  notes the unit told only while the member's reminder is at the minutes read, and never inserts one. See
  [Upgrading](doc/upgrading.md).

## 0.5.1-alpha - 2026-12-22

### Fixed

- The days of an excuse or a pause and the time to catch up are right around a change of time, when the clock runs in a
  timezone that has one: it was an hour off.

## 0.5.0-alpha - 2026-12-18

### Added

- Drafts and trial characters (cat. 13, live role-play): `Build\Purchase` and `Build\Catalog` say what the experience of
  a track buys in a game — up to 500 purchases at a cost per rank, 1 to 100 ranks, requiring only purchases declared
  before them, refunded or not —; `Build\Build` holds the ranks of a character; `Build\Drafts` keeps up to 10 drafts
  over the same experience, each save of a name its next version, checks one with `problems()` (`Build\Problem`,
  `Build\Flaw`: unknown, too many ranks, unmet requirement, refund, over budget) and lets the game master `apply()` it,
  recorded in a `Build\Application`; a draft saved with a `trialBudget` is a trial character, from nothing, never
  applied. `Build\DraftsCodec` keeps them in a JSON column. `Exception\DraftRefused` carries the problems of a draft
  refused.
- An `Excuse` may name the members it excuses (120-46): its last argument, each member once, a thousand at most; every
  member when it names none. `Excuse::covers()`, `names()` and `without()`; `Progression::excusesOf()` lists those that
  name a member, for an export, and erasing a member takes them out of each, removing an excuse that named only them.
- `ProgressionObserver::sharedStreakBroken()` receives a `Streak\SharedStreakBroken` (120-47) once a shared streak's
  run breaks, found by either member's gesture or by the sweep, which now counts it among the streaks broken; like the
  status, it never says which member missed the day. `SharedStreak` keeps the run it was last seen on (`$current`,
  `$lastActive`, `isAlive()`, `seenAt()`).
- The limit of shared streaks holds under a lock (120-48, security): `Progression::invite()` checks both members and
  writes the invitation under a `Contract\SharedStreakLock` of both, `Progression`'s new last argument.
  `Lock\InMemorySharedStreakLock`, the default, holds within one process; `Lock\SymfonySharedStreakLock` holds across
  processes on a `symfony/lock` factory, now suggested, its locks taken in the order of their names.

### Changed

- `ProgressionObserver::streakStarted()` is also told when a run begins after one that broke (120-44), and
  `StreakStarted::$resumed` tells it from the first; the member with a reminder is still told nothing. The pause stays
  off by default (`pause_per_year` 0, 120-45).
- `ProgressionObserver` gains `sharedStreakBroken()`, and `Store\StreakStore` gains `seeShared()` and `aliveShared()`
  and takes a member out of the excuses in `eraseMember()`: an observer or a store of the application's own adds them.

## 0.4.0-alpha - 2026-12-16

### Added

- Shared streaks (HD1): `Progression::invite()`, `accept()` and `leave()` let two members keep a streak together, which
  moves on only on the days both make the gesture, from the day it was accepted; `sharedStreak()` and
  `sharedStreaks()` give a `Streak\SharedStreakStatus`, the run the two are on, never which of them missed a day. A
  member is part of five shared streaks at most, invitations included (`Progression::SHARED_LIMIT`, the constructor's
  last argument).
- Excused days (HD2): `Progression::excuse()` keeps an `Excuse` — an outage, a closure — over which the streaks it names
  do not break, for every member, in each one's day, without growing; `lift()` and `excuses()`. A rebuild respects it.
- Pauses (HD3): `Progression::pause()` pauses a member's streak from a day on, at no cost, within the streak's
  allowance a year (`StreakRule::$pausePerYear`, `pause_per_year`, 0 by default: no pause); `resume()` lifts it from
  today on; `pauses()` lists them, for an export.
- Catch-up (HD5): `StreakRule::$catchUp` (`catch_up: '06:00'`) counts a gesture for its own day only when it is
  recorded within that long after its day ends, for the day it is recorded in past that; `StreakRule::unitOf()`.
- Streaks on a schedule (HD6): `Streak\Schedule` (`schedule: [mon, wed, fri]`) asks a daily streak only for some days
  of the week, the others neither asked for nor counted; `StreakRule::asks()`.
- The reminder of a streak in danger (HD10): `ProgressionObserver::streakStarted()` is told when a member's first run on
  a streak begins and they have no reminder, to offer it; `Progression::remindAt()`, `stopReminding()` and
  `reminder()` keep a `Streak\Reminder` at a time of the member's day; `Progression::remind()`, once an hour, tells
  `ProgressionObserver::streakInDanger()` of each run alive whose day still asks for its gesture, once a day — on the
  last day of the week for a weekly streak.
- `Exception\StreakRefused`, for a pause, an invitation or an answer the library turns down.

### Changed

- `ProgressionObserver` has two more methods, `streakStarted()` and `streakInDanger()`; an observer of the application
  implements them.
- `StreakStore` keeps the paused units, the excuses, the shared streaks and the reminders: `pause()`, `unpause()`,
  `paused()`, `excuse()`, `lift()`, `excuses()`, `share()`, `acceptShared()`, `unshare()`, `shared()`, `sharedWith()`,
  `remind()`, `stopReminding()`, `reminder()` and `reminders()`; `eraseMember()` also deletes the member's pauses,
  reminders and shared streaks. A store of the application implements them and passes the contract test case.
- `StreakCalculator::status()` takes the streak's schedule as its last argument; its kept units are the frozen, paused
  and excused ones.
- `StreakRule` takes a schedule, a catch-up and a yearly pause allowance as its last arguments.

### Security

- A capped experience rule gives nothing for an activity the journal wrote more than five minutes after the end of the
  period it is dated in: a client that set its gesture back to a day whose cap it had not used no longer collects that
  cap. The period stays the one of the declared moment; the leeway is `ProgressionProjection`'s new last argument,
  `$lateness` (audit T-60).

## 0.3.0-alpha - 2026-12-15

### Added

- Resets (GP22): `Progression::reset()` brings a subject back to zero on a track, the history and the milestones kept,
  by gains of the rule `#reset` (`Gain::RESET_RULE`, `Gain::isReset()`) that take back each season's experience; a key
  resets once.

### Changed

- `ExperienceStore::forget()` keeps the gains of a reset, which no activity brings back: a store of the application
  does the same.

## 0.2.1-alpha - 2026-12-11

### Added

- `Contract\DayStartResolver`, `Streak\FixedDayStart` and `Streak\ContextDayStart`: the time a member's day starts at,
  for everyone or read from the activity's context, so that with a day that starts at 04:00 the game finished at 01:00
  counts for the evening before. `ProgressionProjection` takes it as its last argument, midnight by default;
  `StreakUnit::index()` reads the day from it by the wall clock; `StreakState::$dayStart` keeps the last gesture's, read
  by the status, the frozen days and the sweep. `StreakUnit::minutes()` reads a time written `HH:MM`.

### Changed

- `StreakKeeper::record()` takes the gesture's day start as its last argument, and `StreakState` as its last
  property; a store written for 0.2 keeps it with the timezone.

## 0.2.0-alpha - 2026-11-14

### Changed

- `ExperienceStore` and `MilestoneStore` keep the notice of each gain and milestone while it is due: `add()` and
  `reach()` keep it due, `undelivered($subject)` lists them and `markDelivered()` notes one given. Both also give
  `ofMember($member)`, the rows whose subject or member is the member. A store written for 0.1 implements the three
  methods of each.
- `ProgressionProjection` tells the observer at least once: the gain and the milestones it passes are written with
  their notices due before the observer is told, and noted delivered after. An observer that fails leaves them due;
  the entry handed again, the subject's next activity on the track, or `deliver()` tells them, the levels of several
  gains due at once. `StreakKeeper` tells a broken streak before it saves the state, so that a failed observer is told
  again. Observers must be idempotent.

### Added

- `ProgressionProjection::deliver()`: the notices a subject is owed given to the observer, to resume after a failure.
- `Progression::gainsOfMember()` and `milestonesOfMember()`: what the member and their gestures earned, a character's
  included, for an export.

## 0.1.0-alpha - 2026-11-11

### Added

- `Curve` and `Level`: the experience each level starts at, linear, quadratic, exponential or a table the application
  writes, 2 to 1000 levels and at most 10^15 experience; where an amount of experience stands — the level, the
  experience it started at, the next one, what is gained and missing, the percent through it.
- `Period`, `Cap`, `ExperienceRule` and `Gain`: experience per unit of an activity's quantity or per activity, for
  verbs by pattern and context conditions, capped per subject over a day, an ISO week, a month, a year or ever; the
  experience an activity brought a subject on a track, by a rule, in a season.
- `Season`, `SeasonSchedule`, `SeasonLength`, `CalendarSeasons` and `NamedSeasons`: seasons that follow the calendar by
  month (`2026-11`), quarter (`2026-q4`) or year (`2026`) in a timezone, or named and dated ones that never overlap and
  may leave time between them.
- `Subject`, `Milestone`, `Track` and `Tracks`: tracks whose experience goes to the member or to the gesture's object,
  with their rules, curve, seasons and milestones of experience or level; `Tracks::fromArray()` from a configuration,
  with the timezone of caps and calendar seasons; `Names`, the check of the names of tracks, rules, milestones, seasons
  and streaks — 1 to 64 lower-case letters, digits, `_`, `.` or `-`, starting with a letter.
- `StreakUnit`, `Grace`, `StreakRule`, `StreakRules`, `StreakStatus` and `StreakCalculator`: days or ISO weeks in a
  row, a grace of so many missed units in a window, frozen units, the current unit not over yet, the current and the
  best run, counted without visiting the units where nothing can change; `StreakRules::fromArray()` from a configuration.
- `TimezoneResolver`, `FixedTimezone` and `ContextTimezone`: the timezone a member's day is read in, one for all or
  the one the activity's context carries, written by the application from the member's profile.
- `LevelChange`, `ReachedMilestone` and `ProgressionObserver`: what the projection and the sweep tell — a level up or
  down, a milestone reached, a streak broken.
- `ExperienceStore`, `MilestoneStore` and `StreakStore`, with `InMemoryExperienceStore`, `InMemoryMilestoneStore` and
  `InMemoryStreakStore`: gains written once per track, rule and activity, totals by season as `Total`, the experience a
  rule gave in a period, totals before a rebuild; milestones reached once per subject and season; streak gestures once
  per streak and activity, frozen units, and the state that tells when a streak breaks; each with its erasure of a
  member. The implementations in memory empty themselves with `reset()`, for a long-running process.
- `StreakState`, `StreakGesture`, `StreakBroken` and `StreakKeeper`: the gestures recorded and the state brought up to
  date, a broken run told once — by a later gesture or by the sweep, in the member's timezone —, cancellations
  recounted silently, frozen and thawed units.
- `ProgressionProjection`: a projection of `tilttek/activity` that brings each activity's experience to its tracks in
  their seasons up to the caps, tells the levels crossed and the milestones reached, makes the members' streak units
  active, takes back what a cancelled activity brought, and forgets the experience and streak gestures of a period
  before a rebuild, telling then only the levels above those held before. `ProgressionProjection::clearReplay()` forgets
  what the last reset kept for its replay.
- `Progression`, `Standing`, `SeasonResult` and `Erasure`: standings on one or every track, the seasons past, the
  milestones reached, the gains for an export, streaks, frozen and thawed days, the sweep of the broken streaks, and
  the erasure of a member with the gains, milestones and streaks it removed.
- `ProgressionException`, implemented by `InvalidProgression`, `UnknownTrack` and `UnknownStreak`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
