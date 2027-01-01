# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/play-insights-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.1-alpha.

### Changed

- Requires `tilttek/badges` 0.5 and `tilttek/quests` 0.6, the minor versions their main branch opens, and no earlier
  ones.

## 0.2.0-alpha - 2026-12-29

**When upgrading**: on MySQL and MariaDB, run the migration that the next `doctrine:migrations:diff` writes, which
brings the identifiers and the codes to `utf8mb4_bin` and keeps every row. See [Upgrading from
0.1](doc/installation.md#upgrading-from-01). On PostgreSQL, there is nothing to run.

### Security

- On MySQL and MariaDB, two quests, badges, tracks or steps whose codes differ by case, `Chess` and `chess`, no longer
  share one count: the tables took the default collation of the server, which ignores case and accents.
  `PlayInsightsTables::configure()` takes the platform of the connection, which the schema listener gives.

## 0.1.2-alpha - 2026-12-26

### Changed

- Requires `tilttek/progression` 0.6, the minor version its main branch opens, and no earlier one.

### Security

- Requires `phil/reporting-bundle` 0.4.5-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.1-alpha - 2026-12-22

### Fixed

- The last day of a period is right around a change of time, when the clock runs in a timezone that has one: it was an
  hour off.

### Security

- Requires `phil/reporting-bundle` 0.4.4-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.0-alpha - 2026-12-18

### Added

- `PlayRecorder`: quest steps started, succeeded and failed, badges unlocked, levels reached and dice rolled, counted
  by day in the configured time zone; no method takes a player, a member or a session.
- `PlayTallies`: the observer of `tilttek/quests`, `tilttek/progression` and `tilttek/badges` — a completed quest
  counts its steps succeeded, a level up the levels crossed, an award its badge —, which never reads who played; it
  listens to the `QuestCompleted` of `tilttek/quests-bundle`.
- `TallyKey`: names and parts are codes of 1 to 64 characters; a value shaped like an identifier (UUID, ULID, 16
  hexadecimal or 10 decimal digits) or an e-mail address is refused with `InvalidTally`.
- `PlayInsights`: completion by quest step with its success rate, badges by day, drop-off by level (reached less
  reached at the next level) and dice by type, over a period of `phil/reporting-bundle`.
- Four `SeriesSource` of `phil/reporting-bundle`: `tilttek_play_insights.quest_steps`, `.badges_by_day`,
  `.level_drop_off` and `.dice_rolled`, within the 500 labels and 24 series of a chart.
- `DbalTallyStore` on the table `tilttek_play_insights_tally`, with no column for a person or a session, added to the
  schema the ORM generates; two first counts of a key at once both count. `InMemoryTallyStore` for tests.
- The configuration `store`, `connection` and `time_zone`.
- The package skeleton, its documentation in English and French, `CONTRIBUTING.md`, `SECURITY.md` and
  `CODE_OF_CONDUCT.md`.
