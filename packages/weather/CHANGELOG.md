# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/weather` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.1-alpha.

### Changed

- Requires `tilttek/generator` 0.4, the minor version published on 2026-12-31, and no earlier one.

## 0.2.0-alpha - 2026-12-26

### Changed

- The development requirements name `phil/bench`, which runs the benchmarks.

### Security

- Requires `tilttek/dice` 0.4.0-alpha, its latest security release; earlier versions are no longer accepted.
- Requires `tilttek/generator` 0.3.0-alpha, its latest security release; earlier versions are no longer accepted.
- `ClimateReader` made every condition, season and zone of a document before counting them: they are counted first, with
  the same refusals. A definition has at most 64 labels, a condition at most 64 neighbours, and a season at most 64
  conditions.

### Added

- `WeatherTable::absorbing()` and `AbsorbingCondition`: the conditions that never turn into another in a season of a
  zone, and those that lead to them, to warn whoever writes the climates.
- `Snow\SnowEstimate` and `Snow\SnowReading`: the snow at a spot between shelters where it was measured, each counting
  in inverse proportion to its distance; on a shelter, its own reading, told apart from an estimate.
- `Wind\PrevailingWind`, `Wind\WindReading` and `Wind\CompassPoint`: the prevailing wind of several watches, by their
  circular mean, weighed by their durations; none when the winds cancel one another.
- `Exception\InvalidReading`: readings of snow or of wind that cannot be used.

## 0.1.6-alpha - 2026-12-22

### Security

- Requires `tilttek/generator` 0.2.6-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.5-alpha - 2026-12-01

### Security

- Requires `tilttek/generator` 0.2.4-alpha, which requires `twig/twig` 3.31.1 or later, whose sandbox checks the policy
  in more places; earlier versions are no longer accepted.

## 0.1.4-alpha - 2026-11-24

### Changed

- `tilttek/dice` 0.3 required: 0.2 is no longer accepted.

## 0.1.3-alpha - 2026-11-20

### Changed

- `tilttek/dice` 0.2 or 0.3 and `tilttek/generator` 0.2 required: 0.1 of each is no longer accepted.

### Fixed

- `WeatherState::fromArray()` reads a temperature only from a whole number or a text of one: `true` was read as 1
  degree, and `1.0` as 1; both are refused with `InvalidState`.

## 0.1.2-alpha - 2026-11-17

### Changed

- `tilttek/dice` 0.3 accepted as well as 0.1 and 0.2.

## 0.1.1-alpha - 2026-11-14

### Changed

- `tilttek/dice` and `tilttek/generator` 0.2 accepted as well as 0.1.

## 0.1.0-alpha - 2026-11-12

### Added

- The declared climates: `Condition` with its labels, its temperature shift from -20 to 20 and its neighbours; `Season`;
  `SeasonalClimate` with its range from -80 to 80 °C and the weights of its conditions from 1 to 1000; `Zone` with its
  seasons in the order of the year, its persistence from 1 to 20 and its daily roll of `tilttek/dice`, read and rolled
  once to check it gives one whole total; `Climates` with its 1 to 8 languages and 1 to 64 conditions, seasons and
  zones, a label in every language, every neighbour, season and condition declared, the neighbours both ways, and at
  most 20 000 moves between conditions in their weather tables (`Climates::TRANSITIONS`).
- `ClimateReader`: climates from YAML, a file or a decoded document of at most 1 MiB, unknown keys refused, and each
  problem with its place.
- The shipped climates in `data/climates.yaml`, `Climates::default()`: sixteen conditions, eight seasons, and five zones
  — temperate, boreal, mediterranean, arid and tropical — in English and in French.
- `WeatherTable`: the weather as a table with a memory of `tilttek/generator`, as a catalog, a document or a YAML file
  under a name of the caller's choice; a condition that stays by its weight times the zone's persistence or turns into
  a neighbour the season brings, and one the season does not bring that turns into a neighbour it brings or into any of
  its conditions; a temperature that moves by the zone's roll and one degree toward the middle of the range moved by
  the condition, within the range, and comes back by two degrees a day when it is out of it; the zone and the season
  left to the application. The generator files written from the shipped climates in `generators/en` and
  `generators/fr`.
- `Weather`: forecasts of one or more days from a `WeatherState`, in a language of the climates, the same days for the
  same state and seed, within the limits of `tilttek/generator`; `Forecast` with its days and the state the last one
  leaves; `Day` with its condition, label, temperature, zone and season, and its temperature in Fahrenheit;
  `WeatherState` read from and written to a map of texts, with a new season or zone.
- Exceptions under `WeatherException`: `InvalidClimate`, `UnknownClimate` and `InvalidState`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
