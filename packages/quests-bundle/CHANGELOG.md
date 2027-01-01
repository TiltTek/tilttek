# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/quests-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.6.0-alpha.

**When upgrading**: run the migration that the next `doctrine:migrations:diff` writes, which adds a column to
`tilttek_quests_contribution` and keeps every row. See [Upgrading from 0.5](doc/database.md#upgrading-from-05).

### Security

- Refuses `tilttek/activity-bundle` before 0.3.1-alpha when it is installed, whose export of a member could miss their
  latest entries; earlier versions are no longer accepted.

### Added

- The `distinct` steps of `tilttek/quests` 0.6, whose marks the column `mark` keeps.

### Changed

- Requires `tilttek/quests` 0.6, the minor version its main branch opens, and no earlier one.
- The development requirements accept `tilttek/activity` 0.2, the minor version its main branch opens, as well as
  0.1.

## 0.5.0-alpha - 2026-12-29

**When upgrading**: on MySQL and MariaDB, run the migration that the next `doctrine:migrations:diff` writes, which
brings the identifiers and the codes to `utf8mb4_bin` and keeps every row. It stops if a table holds two identifiers
that differ by final spaces only. See [Upgrading from 0.4](doc/database.md#upgrading-from-04). On PostgreSQL, there is
nothing to run.

### Security

- Refuses `tilttek/activity-bundle` before 0.3.0-alpha when it is installed, where MySQL and MariaDB took two members
  whose identifiers differ by case or accents for one; earlier versions are no longer accepted.
- On MySQL and MariaDB, the quests, invitations and duels of `ann` are no longer read, replaced, exported or erased as
  those of `Ann` or `ánn`, and the progress of one is no longer added to the other's: the tables took the default
  collation of the server, which ignores case and accents. `QuestsTables::configure()` takes the platform of the
  connection, which the schema listener gives.
- On MySQL and MariaDB, the completions, contributions, enrolments, invitations and duels of `ann` are no longer read,
  counted, exported or erased as those of a member whose identifier differs by final spaces only, which these databases
  ignore: the lengths are compared too. A row whose key is already the other's is refused with `IdentifierTaken`, and
  theirs stays as it is. A projection logs this as an error, skips the completion and goes on for the others; correct
  one of the two identifiers, then rebuild it. Any other error still stops it.

## 0.4.3-alpha - 2026-12-22

### Changed

- The board of a member's quests has a budget of queries in the tests. The development requirements take
  `phil/dev-tools` 0.9, which counts them.

### Fixed

- A quest that comes back at computed dates, in a timezone other than the clock's, starts at its midnight around a
  change of time, when the clock runs in a timezone that has one: it was an hour off.

### Security

- Refuses `twig/twig` before 3.32.1 when installed: the security release of Twig of 2026-12-21 fixes the advisories on
  the earlier versions, which are no longer accepted. The advisories fixed: `CVE-2026-156287` (high), `CVE-2026-156288`,
  `CVE-2026-156285` and `CVE-2026-156286`.

## 0.4.2-alpha - 2026-12-18

### Security

- With the next release of `tilttek/quests`, the draws of the quests of the day are keyed on a key derived from
  `draw.salt` (`%kernel.secret%` by default) by HKDF-SHA256, no longer on the secret itself: every member's quests of
  the day change once, on the day of the upgrade, and a rebuild replays the past draws under the new key.
- Requires `tilttek/quests` 0.5.1-alpha, its latest security release; earlier versions are no longer accepted.

## 0.4.1-alpha - 2026-12-16

### Security

- Requires `tilttek/quests` 0.5.0-alpha, its latest security release; earlier versions are no longer accepted.

## 0.4.0-alpha - 2026-12-15

### Added

- `time_limit` and `together` in a quest's configuration and definition, and `split` in a reward's, read by
  `tilttek/quests`; `tilttek:quests:list` marks a reward split.
- `DbalInvitationStore` and the table `tilttek_quests_invitation`, keyed on quest and member, for the invitations to
  the team quests that start together; exported and erased with the member through `phil/privacy-bundle`.
- The states `gathering` and `expired`, in English and French.

### Changed

- Requires `tilttek/quests` 0.4.0-alpha, released beside this version, for `time_limit`, `together` and `split`; earlier
  versions are no longer accepted.

## 0.3.3-alpha - 2026-12-11

### Added

- `draw` in the configuration: how many quests of the day each member draws from each pool, the time the club's day
  turns over at, its timezone and the salt, `%kernel.secret%` by default; pools, rollover and timezone checked when
  the container is compiled. The quests read `daily` and `pool` from `tilttek/quests`, in the configuration and in the
  database alike.
- `tilttek_quests_drawn(member, pool)`, a member's quests of the day; the detail shows until when a quest's occurrence
  is open, in its timezone (`until`, in English and French).

### Changed

- The configuration checks that a duration lasts from a fixed instant rather than the system clock, which phil/dev-tools
  0.5 forbids outside a PSR-20 clock.

## 0.3.2-alpha - 2026-11-25

### Security

- `twig/twig` older than 3.31.1 refused, for the security fixes of that version: its sandbox checks the policy in more
  places, and a template can no longer replace the content of a `Markup`.

## 0.3.1-alpha - 2026-11-24

### Changed

- Requires the latest minor of each dependency: `doctrine/orm` 3.8, `doctrine/dbal` 4.6, `doctrine/doctrine-bundle` 3.4,
  `twig/twig` 3.31.

## 0.3.0-alpha - 2026-11-17

### Changed

- `Tilttek\Quests\Contract\TeamMembership` is a service of the bundle, given to `Quests` for `tilttek/quests` 0.3:
  the library's `NoTeamMembership`, which refuses every team quest, until the application aliases the interface to
  its own service. An application that uses team quests aliases it before upgrading.
- It requires `tilttek/quests` 0.3.

## 0.2.0-alpha - 2026-11-14

### Changed

- `DbalDuelStore::transition()`: an `UPDATE … WHERE status = ?` that changes a duel only from the status it was read
  in, for `tilttek/quests` whose answers, expiries and wins no longer overwrite one another.
- The bundle requires `tilttek/quests` `^0.2@dev`, whose `Store\DuelStore::transition()` `DbalDuelStore` implements.

### Fixed

- `QuestsPrivacy` implements `Phil\PrivacyBundle\Application\Contract\PersonalDataExporter` and `PersonalDataEraser`,
  the interfaces `phil/privacy-bundle` exposes, and the bundle registers it when they exist: the export and the
  erasure of a member now reach it.

## 0.1.0-alpha - 2026-11-11

### Added

- `AlmanacSchedule` and `AlmanacScheduleReader`: quests that come back at dates `phil/almanac` computes — from a rule,
  until another rule or for so many days —, each occurrence named by the date it opens on.
- `DbalContributionStore`, `DbalEnrolmentStore`, `DbalCompletionStore` and `DbalDuelStore`: the four stores of the
  library on Doctrine DBAL, dates in UTC.
- `DbalCatalog`: quests kept in the database as JSON definitions, read by the bundle's reader, chains checked on save
  and removal.
- `QuestsTables`, `QuestsSchemaListener` and `Rows`: the five tables — contributions, enrolments, completions, duels,
  definitions — added to the schema the ORM generates for their connection, and the insertion written once per
  platform.
- `TilttekQuestsBundle` and its configuration `tilttek_quests`: the store — Doctrine DBAL or memory —, the connection,
  the timezone of the quests' dates, the catalog — configured or kept in the database, not both —, the quests checked
  when the container is compiled, the lifetime of a duel offer, the name of the projection, the translation domain and
  the kind of a member for the privacy module. The stores in memory are tagged `kernel.reset`. The projection forgets
  its replay when the kernel resets.
- `QuestsServices`: the stores, the reader, the catalog, `Quests`, `Duels`, and the projection tagged for
  `tilttek/activity-bundle`, with the schema listener, the commands and the Twig functions when their components are
  installed.
- `DispatchingObserver`, `DuelWon` and `DuelExpired`: the library's `QuestCompleted` dispatched as it is, with the
  rewards and their members, and the duels won and expired.
- `QuestsExtension` and the templates `list.html.twig` and `detail.html.twig`, with their texts in English and French.
- `ListCommand`, `ShowCommand` and `ExpireCommand`: `tilttek:quests:list`, `tilttek:quests:show` and
  `tilttek:quests:expire`.
- `QuestsPrivacy`: the export and erasure of a member for `phil/privacy-bundle`, module `tilttek_quests`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
