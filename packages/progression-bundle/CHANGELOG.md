# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/progression-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.7.1-alpha.

### Security

- Refuses `tilttek/activity-bundle` before 0.3.1-alpha when it is installed, whose export of a member could miss their
  latest entries; earlier versions are no longer accepted.

### Changed

- The development requirements accept `tilttek/activity` 0.2, the minor version its main branch opens, as well as
  0.1.

## 0.7.0-alpha - 2026-12-29

**When upgrading**: on MySQL and MariaDB, run the migration that the next `doctrine:migrations:diff` writes, which
brings the identifiers and the codes to `utf8mb4_bin` and keeps every row. It stops if a table holds two identifiers
that differ by final spaces only. See [From 0.6 to 0.7](doc/upgrading.md#from-06-to-07). On PostgreSQL, there is nothing
to run.

### Security

- Refuses `tilttek/activity-bundle` before 0.3.0-alpha when it is installed, where MySQL and MariaDB took two members
  whose identifiers differ by case or accents for one; earlier versions are no longer accepted.
- On MySQL and MariaDB, the experience, milestones and streaks of `ann` are no longer read, replaced, exported or erased
  as those of `Ann` or `ánn`: the tables took the default collation of the server, which ignores case and accents.
  `ProgressionTables::configure()` takes the platform of the connection, which the schema listener gives.
- On MySQL and MariaDB, the experience, the milestones, the streaks and the reminders of `ann` are no longer read,
  counted, exported or erased as those of a member whose identifier differs by final spaces only, which these databases
  ignore: the lengths are compared too. A row whose key is already the other's is refused with `IdentifierTaken`, and
  theirs stays as it is. A projection logs this as an error, skips the milestone or the streak and goes on for the
  others; correct one of the two identifiers, then rebuild it. Any other error still stops it.

## 0.6.0-alpha - 2026-12-26

### Changed

- Requires `tilttek/progression` 0.6.0-alpha, released beside this version, for the method its `StreakStore` gains;
  earlier versions are no longer accepted. A store of the application adds it: see
  [Upgrading](doc/upgrading.md).

### Fixed

- `DbalStreakStore::markReminded()` notes the unit a reminder was told for by an `UPDATE` conditional on the member, the
  streak and the minutes read. `tilttek:progression:remind` no longer writes back a reminder turned off, set to another
  time or erased while it runs, even after the member was erased.
- The message `streak.grace` has a form for no miss left, in English and in French: translating it with a count of 0
  failed. The template of the bundle does not draw it then; a template of the application may.

## 0.5.1-alpha - 2026-12-22

### Security

- Refuses `twig/twig` before 3.32.1 when installed: the security release of Twig of 2026-12-21 fixes the advisories on
  the earlier versions, which are no longer accepted. The advisories fixed: `CVE-2026-156287` (high), `CVE-2026-156288`,
  `CVE-2026-156285` and `CVE-2026-156286`.

## 0.5.0-alpha - 2026-12-18

### Added

- `shared_streaks.lock_factory` (`lock.factory`): the Symfony lock factory under which `Progression::invite()` checks
  and writes an invitation, so that the limit of shared streaks holds when two invitations of a member arrive at once
  (120-48, security). `symfony/lock` is now required; the `memory` store keeps the lock of the process. A race between
  processes on SQLite tests it, with and without the lock.
- `SharedStreakBroken` is dispatched once a shared streak breaks, by the gesture of either member or by
  `tilttek:progression:sweep` (120-47).
- `tilttek:progression:excuse --member=member:42` excuses only the members named (120-46); the list of excuses tells
  how many members each names.
- `DbalStreakStore` keeps the members an excuse names (`members` column of `tilttek_progression_streak_excuse`) and the
  run a shared streak was last seen on (`current_run` and `last_active` columns of `tilttek_progression_shared_streak`,
  with an index on the streak and the run): the application's next migration adds the three columns.

### Changed

- The export of a member's shared streaks masks the other member (120-50): `with` reads `[masked]`
  (`ProgressionPrivacy::MASKED`) and `role` says whether the member invited or was invited. The export lists the
  excuses that name the member, and the erasure takes them out of each, deleting an excuse that named only them; the
  report names `tilttek_progression_streak_excuse` too.
- `StreakStarted` is also dispatched when a member's run begins after one that broke (120-44).
- Accepts `tilttek/progression` 0.5, the minor version its main branch opens, as well as 0.4.

## 0.4.0-alpha - 2026-12-16

### Added

- The streaks of `tilttek/progression`'s next version in the configuration: `schedule` (the days of the week a daily
  streak asks for), `catch_up` (how long after a unit ends a late gesture still counts for it) and `pause_per_year`
  under each streak, and `shared_streaks.limit` (5).
- `DbalStreakStore` keeps the paused units, the excuses, the shared streaks and the reminders in four new tables —
  `tilttek_progression_streak_pause`, `tilttek_progression_streak_excuse`, `tilttek_progression_shared_streak`,
  `tilttek_progression_streak_reminder` —, which the application's next migration creates.
- `tilttek:progression:remind`, to run once an hour, dispatches `StreakInDanger` for each member whose reminder time
  has come; `tilttek:progression:excuse` excuses an outage, lifts an excuse or lists them.
- `StreakStarted` and `StreakInDanger` are dispatched as they are, like `StreakBroken`.
- The privacy module exports the member's pauses, reminders and shared streaks, and erases them with the member, the
  shared streaks ending for the other member too.

### Security

- Requires `tilttek/progression` 0.4.0-alpha, its latest security release; earlier versions are no longer accepted.

## 0.3.0-alpha - 2026-12-15

### Changed

- `DbalExperienceStore::forget()` keeps the gains of a reset of `tilttek/progression`.
- Requires `tilttek/progression` 0.3.0-alpha, released beside this version, whose changes it follows; earlier versions
  are no longer accepted.

## 0.2.3-alpha - 2026-12-11

### Added

- `day_start` and `day_start_context` in the configuration: the time members' days start at, `HH:MM`, checked when the
  container is compiled, and the key of the activity's context that holds a member's own; with `04:00`, a game finished
  at 01:00 counts for the day before.
- `DbalStreakStore` keeps the day start of each state in a `day_start` column of `tilttek_progression_streak_state`, 0
  by default for the rows already there. An existing table gains the column through the application's next migration.

## 0.2.2-alpha - 2026-11-25

### Security

- `twig/twig` older than 3.31.1 refused, for the security fixes of that version: its sandbox checks the policy in more
  places, and a template can no longer replace the content of a `Markup`.

## 0.2.1-alpha - 2026-11-24

### Changed

- Requires the latest minor of each dependency: `doctrine/orm` 3.8, `doctrine/dbal` 4.6, `doctrine/doctrine-bundle` 3.4,
  `twig/twig` 3.31.

## 0.2.0-alpha - 2026-11-14

### Changed

- `DbalExperienceStore` and `DbalMilestoneStore` implement the notices of `tilttek/progression` 0.2: a `delivered`
  column on `tilttek_progression_gain` and `tilttek_progression_milestone`, true by default for the rows already there,
  false on insertion and turned true once the observer was told; `ofMember()` reads a member's rows for the export.
  An existing table gains the column through the application's next migration.
- `LevelUp`, `ReachedMilestone` and `StreakBroken` are dispatched at least once: a listener that failed is called again
  when the projection is handed the entry again, with the subject's next activity, or through
  `ProgressionProjection::deliver()`. Listeners must be idempotent.
- The bundle requires `tilttek/progression` `^0.2@dev`.

### Fixed

- The export of a member lists the gains and the milestones their gestures brought to a character, which the erasure
  already deleted.
- `ProgressionPrivacy` implements `Phil\PrivacyBundle\Application\Contract\PersonalDataExporter` and `PersonalDataEraser`,
  the interfaces `phil/privacy-bundle` exposes, and the bundle registers it when they exist: the export and the
  erasure of a member now reach it.

## 0.1.0-alpha - 2026-11-11

### Added

- `DbalExperienceStore`, `DbalMilestoneStore`, `DbalStreakStore` and `Rows`: the three stores on Doctrine DBAL,
  each row written once by a statement that writes nothing on a duplicate, totals by sums, dates in UTC.
- `ProgressionTables` and `ProgressionSchemaListener`: the five tables of the gains, the milestones, the streak
  gestures, the frozen units and the streak states, added to the schema the ORM generates for their connection.
- `TilttekProgressionBundle`: the `tilttek_progression` configuration — the store, the connection, the timezone, the
  tracks with their curves, subjects, seasons, rules and milestones, the streaks with their unit, grace and context,
  the context key of a member's timezone, the projection's name, the translation domain and the kind of a member —,
  the names kept as written, checked when the container is compiled.
- `ProgressionServices`: the stores on Doctrine DBAL or in memory, the tracks, the streaks, the timezone resolver,
  `StreakKeeper`, `Progression` and the projection tagged `tilttek_activity.projection`. The stores in memory are tagged
  `kernel.reset`. The projection forgets its replay when the kernel resets.
- `DispatchingObserver`, `LevelUp` and `LevelDown`: the level changes, the milestones reached and the broken streaks
  as events of the application's dispatcher.
- `ProgressionExtension` and the templates `bar.html.twig` and `streak.html.twig`, with their English and French
  translations.
- `SweepCommand` (`tilttek:progression:sweep`) and `ShowCommand` (`tilttek:progression:show`).
- `ProgressionPrivacy`: the export and erasure of a member's progression for `phil/privacy-bundle`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
