# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/weather` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.0-alpha.

### Added

- `WeatherTable::absorbing()` and `AbsorbingCondition`: the conditions that never turn into another in a season of a
  zone, and those that lead to them, to warn whoever writes the climates.
- `Snow\SnowEstimate` and `Snow\SnowReading`: the snow at a spot between shelters where it was measured, each counting
  in inverse proportion to its distance; on a shelter, its own reading, told apart from an estimate.
- `Wind\PrevailingWind`, `Wind\WindReading` and `Wind\CompassPoint`: the prevailing wind of several watches, by their
  circular mean, weighed by their durations; none when the winds cancel one another.
- `Exception\InvalidReading`: readings of snow or of wind that cannot be used.

## 0.1.6-alpha - 2026-12-22
