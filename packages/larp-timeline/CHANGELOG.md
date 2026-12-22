# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/larp-timeline` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.1-alpha.

### Changed

- Accepts `tilttek/fantasy-calendar` 0.2.

## 0.1.0-alpha - 2026-12-08

### Added

- `WorldDate`, `Precision` and `Span`: a date of the world to the day, the month, the year, the decade or the century,
  approximate or uncertain, in years within a million of year 0, months 1 to 100 and days 1 to 1 000; its canonical
  text in the spirit of EDTF (`1420-03-15`, `1420-03`, `1420`, `142X`, `14XX`, then `~`, `?` or `%`), a decade or a
  century named by its year nearest year 0 (`-142X` holds -1429 to -1420); the days it covers in a calendar of
  `tilttek/fantasy-calendar`, a decade or a century cut at the bounds of the years, the months without days skipped,
  the refusals of the calendar wrapped.
- `Bound` and `BoundKind`: a known date, an unknown one (an empty text) or an open one (`..`), kept apart.
- `Entry` and `Link`: an event, on one date, or a period with at least one dated bound; an identifier of 1 to 64
  characters, a title of 1 to 200, up to 50 links each once; immutable `with…()`; `isSeenBy()`.
- `Audience`, `AudienceKind` and `Viewer`: everyone, the team, or 1 to 50 keys; the team reads everything; a player
  holds up to 200 keys.
- `RevealTime`: a wall time read in a region of the time zone database or `UTC` (abbreviations and offsets refused, a
  skipped wall time refused, a wall time seen twice taken as the first), an instant kept to the second, its UTC text;
  `local()`, `isDueAt()` from its second, `isBefore()`.
- `Timeline` and `Status`: up to 10 000 entries built at once and checked against the calendar (an end before every day
  of the start refused, an end within a blurred start accepted); `with()` in place, `without()`, `get()`, `has()`,
  `span()`, `entries()` in the order of the world, `entriesAsAdded()`, `statusOn()` among seven statuses, `between()`,
  `involving()` and `seenBy()`; identifiers made of digits handled.
- `Layout` and `Placement`: the entries of a window in the lowest free row, by two heaps, in O(n log n), with
  `continuesBefore`, `continuesAfter`, `blurredStart` and `blurredEnd`.
- `TimelineReader`: `seenBy()`, `nextReveal()` and `revealedSince()` by a PSR-20 clock.
- `TimelineCodec`: the stored form, version 1, the calendar checked, every key exact, the place of each refusal named,
  duplicates refused, the order of addition kept.
- `Exception\LarpTimelineExceptionInterface`, `InvalidLarpTimeline` and `UnknownEntry`.
- The fuzz targets `world-date` and `timeline`, and the benchmark of 10 000 entries: the stored form read back, the
  order of the world, a player's view, the frieze of a century and the status of an entry.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
