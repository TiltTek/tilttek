# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/seasonal-events` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.1-alpha.

### Changed

- The development requirements ask for `tilttek/quests` 0.6, the minor version its main branch opens, and no earlier one.
- The development requirements accept `tilttek/collections` 0.5, the minor version its main branch opens, as well as 0.3
  and 0.4.

## 0.2.0-alpha - 2026-12-29

### Added

- A season can follow the local time of each member rather than the one timezone of the site: `Season::$local`, or
  `'local' => true` in a definition. `SeasonalEvents::for($timezone)` answers for a member, through the same
  `ActiveContent` port, and `Season::in($timezone)` gives the season to a bridge. A time of the season keeps its code in
  every timezone, so that a quest is not done twice by changing timezone. The other seasons are unchanged.

### Changed

- The development requirements name `phil/bench`, which runs the benchmarks.

## 0.1.2-alpha - 2026-12-22

### Changed

- Also accepts `tilttek/collections` 0.4.
- The development requirements take `tilttek/collections` 0.3 and `tilttek/quests` 0.4, the minor versions published on
  2026-12-15, and no earlier ones.

## 0.1.1-alpha - 2026-11-20

### Fixed

- `Multiplier::apply()` multiplies the hundreds and the rest of an amount apart: an amount whose product with the
  percent went past `PHP_INT_MAX` while its result fits is multiplied, and one whose result does not fit is refused with
  `InvalidSeason` rather than failing with a `TypeError`.

## 0.1.0-alpha - 2026-11-13

### Added

- `SeasonSchedule`: a season that comes once or each year by an RFC 5545 yearly rule, in its timezone, up to 183 days,
  with its times found at a moment, after a moment and between two dates.
- `Season`, `SeasonalEvent`, `Content`, `ContentKind` and `Multiplier`: the quests, items and decorations a season and
  its events bring, and the multiplier of a ledger, only on an event announced at least a day ahead.
- `SeasonalEvents`, `Snapshot`, `ActiveSeason`, `ActiveEvent` and `Period`: what is on at a moment, the events
  announced, and the next time of a season, each time coded by the date of its first day.
- `ActiveContent`: the port the other packages read what is on through.
- `SeasonCatalogue`, `InMemorySeasonCatalogue` and `SeasonReader`: seasons from code or plain arrays, read and written
  back, at most 100 in a list; sample seasons in `resources/sample-seasons.php`.
- `Bridge\Quests\SeasonQuestSchedule` and `Bridge\Collections\SeasonalItems`: the optional bridges to `tilttek/quests`
  and `tilttek/collections`.
- `SeasonalEventsException` and `InvalidSeason`.
- A fuzz target of the definitions and benchmarks of the questions of a moment.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
