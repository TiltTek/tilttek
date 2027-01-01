# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/leaderboards-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.4.1-alpha.

### Security

- Refuses `tilttek/activity-bundle` before 0.3.1-alpha when it is installed, whose export of a member could miss their
  latest entries; earlier versions are no longer accepted.

### Changed

- The development requirements accept `tilttek/activity` 0.2, the minor version its main branch opens, as well as
  0.1.

### Fixed

- The documentation installs the recipes of the kit one at a time, and says that `symfony/http-client` is needed: its
  command named several at once, which `ux:install` refuses.

## 0.4.0-alpha - 2026-12-29

**When upgrading**: on MySQL and MariaDB, run the migration that the next `doctrine:migrations:diff` writes, which
brings the identifiers and the codes to `utf8mb4_bin` and keeps every row. It stops if a table holds two identifiers
that differ by final spaces only. See [Upgrading from 0.3](doc/database.md#upgrading-from-03). On PostgreSQL, there is
nothing to run.

### Changed

- The development requirements accept `phil/privacy-bundle` 0.7, the minor version its main branch opens, as well as
  0.6.

### Security

- Refuses `tilttek/activity-bundle` before 0.3.0-alpha when it is installed, where MySQL and MariaDB took two members
  whose identifiers differ by case or accents for one; earlier versions are no longer accepted.
- On MySQL and MariaDB, the scores, the exclusions and the choice to appear by name or pseudonym of `ann` are no longer
  read, replaced, exported or erased as those of `Ann` or `ánn`: the tables took the default collation of the server,
  which ignores case and accents. `LeaderboardsTables::configure()` takes the platform of the connection, which the
  schema listener gives.
- On MySQL and MariaDB, the scores, exclusions, leagues, leads and appearances of `ann` are no longer read, counted,
  exported or erased as those of a member whose identifier differs by final spaces only, which these databases ignore:
  the lengths are compared too. A row whose key is already the other's is refused with `IdentifierTaken`, and theirs
  stays as it is. A projection logs this as an error, skips the score or the place in the league and goes on for the
  others; correct one of the two identifiers, then rebuild it. Any other error still stops it.

## 0.3.2-alpha - 2026-12-22

### Changed

- The templates page names only the PHIL UX kit, the one whose recipes the package is built of: the Shadcn kit
  is no longer said to render them alike.
- A standing has a budget of queries in the tests: eight, whatever the number of members ranked. The development
  requirements take `phil/dev-tools` 0.9, which counts them.

### Security

- Refuses `twig/twig` before 3.32.1 when installed: the security release of Twig of 2026-12-21 fixes the advisories on
  the earlier versions, which are no longer accepted. The advisories fixed: `CVE-2026-156287` (high), `CVE-2026-156288`,
  `CVE-2026-156285` and `CVE-2026-156286`.

## 0.3.1-alpha - 2026-12-18

### Changed

- The development requirements take `phil/ux-kit-bundle`, the new name of `phil/ux-kit`, which the suggestions name too.

### Security

- Refuses `symfony/cache` before 8.2.2 when installed: the package runs it when the application has it, and the security
  releases of Symfony of 2026-12-16 fix the advisories on the earlier versions, which are no longer accepted. The
  advisories fixed: `symfony/cache` `CVE-2026-149635` (high) and `CVE-2026-149637` (high).

## 0.3.0-alpha - 2026-12-16

### Added

- `league_exclusions`, false by default: true gives the `ExclusionStore` to `Leagues`, whose leagues then honour the
  exclusions.

### Changed

- Requires the version of `tilttek/leaderboards` released beside this one, for the exclusions in the leagues.
- Accepts `tilttek/leaderboards` 0.4, the minor version published on 2026-12-16, as well as 0.3.

## 0.2.0-alpha - 2026-12-15

### Added

- `DbalExclusionStore` and the table `tilttek_leaderboards_exclusion`, keyed on member, board — `*` for every board —
  and start, given to `Leaderboards` in memory and in DBAL alike; the exclusions are exported and erased with the
  member through `phil/privacy-bundle`.

### Changed

- Requires `tilttek/leaderboards` 0.3.0-alpha, released beside this version, for the exclusions; earlier versions are no
  longer accepted.

## 0.1.5-alpha - 2026-12-11

### Security

- Requires Symfony UX 3.9 (`symfony/ux-twig-component`), for its hardening of the requests the components answer;
  earlier versions are no longer accepted.

### Added

- `doc/scheduling.md` says that two runs at the same moment tell each snapshot and each settlement once, the insert
  that lands deciding which run dispatches the events; a test runs `TakeDueHandler` on what another run took
  meanwhile.

### Changed

- `LeaderboardsExtension` given no clock dates the league screen and the celebration by Symfony's global clock,
  `Clock::get()`, no longer by the system's. `symfony/clock` moves from the development requirements to the
  requirements.

### Fixed

- The command that runs the integration suite, in `doc/testing.md`, names `packages/leaderboards-bundle`, the
  package's path in the monorepo, no longer `packages/tilttek-leaderboards-bundle`.

## 0.1.4-alpha - 2026-12-02

### Changed

- The schedule `tilttek_leaderboards` is stateful by default: the bundle prepends `stateful: true` and
  `process_only_last_missed_run: true` to `scheduler.schedules.tilttek_leaderboards` of Symfony 8.2, so that a worker
  that restarts resumes where the last one stopped, sends the runs missed meanwhile as one, and runs under the lock
  `scheduler_tilttek_leaderboards` of `lock.factory` when that service exists. The application's own
  `scheduler.schedules.tilttek_leaderboards` passes over these options; the doc says how to share the pool and the
  lock between hosts.

## 0.1.3-alpha - 2026-12-01

### Changed

- The development requirements accept `phil/privacy-bundle` 0.4, the minor version of its main branch and no earlier
  one, so that the package installs on its own beside that bundle.

### Security

- Requires `tilttek/leaderboards` 0.2.2-alpha, whose `Chance::roll()` seeds the dice of a team under a key HKDF derives
  from the secret, no longer under the secret itself; earlier versions are no longer accepted.

## 0.1.2-alpha - 2026-11-25

### Changed

- The development requirements accept `phil/privacy-bundle` 0.3, the version published on 2026-11-24, and no earlier
  one, so that the package installs on its own beside the published version of that bundle.

### Security

- `twig/twig` older than 3.31.1 refused, for the security fixes of that version: its sandbox checks the policy in more
  places, and a template can no longer replace the content of a `Markup`.

## 0.1.1-alpha - 2026-11-24

### Changed

- The development requirements accept `phil/privacy-bundle` 0.2, its latest published minor version, and no earlier
  one, so that the package installs on its own beside the published version of that bundle.
- Requires the latest minor of each dependency: `doctrine/orm` 3.8, `doctrine/dbal` 4.6, `doctrine/doctrine-bundle` 3.4,
  `twig/twig` 3.31, `symfony/ux-twig-component` 3.8.

## 0.1.0-alpha - 2026-11-15

### Added

- `LeaderboardsTables` and `LeaderboardsSchemaListener`: the nine tables of the contributions, the scores, the
  snapshots, their lines, the members' choices of appearance, the tiers, the memberships and the settled weeks of the
  leagues, and the leads taken, added to the schema the ORM generates for their connection.
- `DbalScoreStore::keep()`: a reported score inserted when the member holds none, or else written by an `UPDATE`
  whose condition is the comparison of `tilttek/leaderboards`, so that two reports at the same moment never let the
  older or lower one win.
- `DbalScoreStore`, `DbalSnapshotStore`, `DbalAppearanceStore`, `DbalLeagueStore`, `DbalLeadStore` and `Rows`: the five
  stores on Doctrine DBAL, a contribution, a snapshot, a membership and a lead written once by a statement that writes
  nothing on a duplicate, a score and its tie-breaks replaced in one transaction, the first scores read in the order of
  the board's ranking among everyone or a circle, the contributions older than a window taken out, a member placed among
  their cohort, a week settled once in one transaction, the moments in columns of the type `datetime_utc_immutable`, the
  column `placing` quoted by the platform; tested on SQLite, MySQL 8.4 and PostgreSQL 17.
- `TilttekLeaderboardsBundle`: the `tilttek_leaderboards` configuration — the store, the scores in Valkey, the
  connection, the timezone, the boards with their measures, verbs, context conditions, periods, sliding windows,
  timezones, seasons, ties, tie-breaks, snapshot sizes, leagues and how their divisions are formed, rankings by object,
  titles and the luck of teams, the projection's name, the schedule, the secret of the luck, the subdirectory of the
  kit's recipes, the celebration and when a first place is told — `celebrate_on`, `period_close` by default or
  `score_change` —, the translation domain and the kind of a member —, the boards' names
  kept as written, checked when the container is compiled.
- `LeaderboardsServices`: the stores on Doctrine DBAL or in memory, the scores in Valkey on a client Symfony Cache
  connects from a DSN or on the application's own client named by `valkey.client` — the redis extension, Relay, Predis
  or valkey-glide-php —, with common commands only and no persistence command, the boards, `Leagues`, `Leaderboards` and
  the projection tagged `tilttek_activity.projection`, given the clock. The stores in memory are tagged `kernel.reset`.
- `DispatchingObserver`, `SnapshotTaken`, `LeagueSettled`, `TopReached`, `Summit` and `CelebrateOn`: a snapshot
  taken, a week of a league settled and a member who reached the top — first of a snapshot once the period closed, in
  the lead of the period under way as their score changed, or promoted into the highest tier — as events of the
  application's dispatcher, once per board, period and member, each carrying how the member chose to appear.
- `LeadWatch`, `Lead`, `LeadStore` and `InMemoryLeadStore`: with `celebrate_on: score_change`, the store of scores
  that watches the lead — a score kept in the period under way that puts its member first among at least two, when
  they were not first before —, the leads claimed once per board, period and member, so that a rebuild tells nothing
  new; a reported score goes through the watched store's `keep()`, and takes the lead only when it was kept.
- `LeaderboardsExtension`, `LeagueView`, `CelebrationView`, `KitComponents`, `KitSubdirectoryPass` and the templates
  `standing.html.twig`, `division.html.twig`, `league.html.twig`, `teams.html.twig` and `celebration.html.twig`: a
  standing, a snapshot, a division, a member's league screen, a ranking of teams and the celebration of a member who
  reached the top — the last three built of the recipes `Card`, `Badge`, `Empty` and `Celebration` of a UX Toolkit kit,
  named after the Toolkit's subdirectory; the celebration accessible, its message in a polite live region, no motion
  where it is reduced, no sound, shown to the member alone, configured by `celebration`, after the close of the period
  or while the member leads the period under way —, the titles a member holds, with their English and French translations.
- `SnapshotCommand` (`tilttek:leaderboards:snapshot`), `SettleCommand` (`tilttek:leaderboards:settle`), `SlideCommand`
  (`tilttek:leaderboards:slide`) and `ShowCommand` (`tilttek:leaderboards:show`).
- `LeaderboardsSchedule`, `TakeDue` and `TakeDueHandler`: the schedule `tilttek_leaderboards` on Symfony Scheduler,
  which takes the snapshots, settles the weeks and slides the windows due at the configured frequency.
- `LeaderboardsPrivacy`: the export and erasure of a member's scores, lines, choice, tiers, memberships and leads for
  `phil/privacy-bundle`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
