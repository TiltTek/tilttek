# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/gm-screen` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.2-alpha.

### Security

- Requires `tilttek/rpg-systems` 0.2.0-alpha, its latest security release; earlier versions are no longer accepted.
- Requires `tilttek/conditions` 0.3.0-alpha, its latest security release; earlier versions are no longer accepted.
- Requires `tilttek/reference-tables` 0.2.1-alpha, its latest security release; earlier versions are no longer accepted.

### Changed

- Accepts `tilttek/conditions` 0.3.
- The development requirements name `phil/bench`, which runs the benchmarks.

## 0.1.1-alpha - 2026-12-22

### Changed

- Requires `tilttek/reference-tables` 0.2, the minor version published on 2026-12-18, and no earlier one.

## 0.1.0-alpha - 2026-12-08

### Added

- `Screen`: a game master's screen for one campaign, by identifiers — its title and up to 48 panels, each key once —,
  checked as a whole, each change returning a new value.
- `Panel` and `PanelKind`: a panel found by its key, of rules never empty, of a free note, of 1 to 64 reference tables
  or of 1 to 64 conditions named by their keys, each once; texts of 20 000 characters, valid UTF-8, trimmed, without
  control characters in a title nor direction overrides anywhere.
- `Placement` and `Side`: a panel placed before or after another by its key; `Screen::ordered()` shows the panels
  without a placement in the order given, each with the panels placed next to it in the order given, in linear time; a
  placement naming the panel itself or a panel the screen lacks, and placements that loop, are refused.
- `GmScreens`: create, change as a whole by the game master — the campaign and the game master kept —, add, change in
  place, place elsewhere and remove a panel, hand over, delete, and read one screen or those of a campaign up to 1000;
  a change that leaves the screen as it was keeps and tells nothing; it keeps no state between calls.
- `Contract\TableIndex` and `Contract\ConditionIndex`: the tables and the conditions a panel may name, checked when a
  panel first names them, so that an entry later gone from its catalogue blocks nothing; `UnknownReference` names the
  panel, the kind and the entry.
- `Adapter\ReferenceTablesIndex` and `Adapter\ConditionsIndex`: the indexes over a `TableCatalogue` of
  `tilttek/reference-tables` and a `ConditionCatalogue` of `tilttek/conditions`.
- `View\ScreenView` and `View\PanelView`: the screen as its game master sees it, the panels in the order shown with the
  entries their index no longer has, and `toArray()` for a page.
- The events `ScreenCreated`, `ScreenChanged`, `PanelAdded`, `PanelChanged`, `PanelMoved`, `PanelRemoved`,
  `ScreenHandedOver` and `ScreenDeleted`, by identifiers only, told once to a `Contract\ScreenObserver`.
- `Contract\ScreenStore`, kept at a version, deleted at a version and read by campaign, and
  `Store\InMemoryScreenStore` for tests.
- The exceptions `InvalidScreen`, `UnknownReference`, `ScreenRefused`, `ScreenNotFound` and `ScreenConflict`, under
  `GmScreenException`.
- Benchmarks of the largest screen: viewed, a panel placed elsewhere, a whole check.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
