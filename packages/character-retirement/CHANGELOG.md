# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/character-retirement` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.3-alpha.

### Security

- Requires `tilttek/rpg-systems` 0.2.0-alpha, its latest security release; earlier versions are no longer accepted.
- Requires `tilttek/character-sheet` 0.1.2-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.2-alpha - 2026-12-22

### Security

- The refusal to end a character that already ended no longer names the campaign it ended in, which may be another
  table's.

## 0.1.1-alpha - 2026-12-08

### Security

- Requires `tilttek/character-sheet` 0.1.1-alpha, which no longer accepts the versions of `tilttek/rpg-systems` before
  its security fix; earlier versions are no longer accepted.

## 0.1.0-alpha - 2026-11-29

### Added

- `FrozenSheet`: a sheet of `tilttek/character-sheet` frozen as it stood, computed by its rules — name, system,
  level, attributes, derived values, charges left in each pool, items with their quantity, the fields of the campaign
  —, within the bounds of that package; written as plain values for a JSON column and read back with every key, type
  and bound checked.
- `Ending`, `Fate` and `Visibility`: the end of a character's story in a campaign — retired, died or lost —, dated, at
  a session, with a cause of 1 to 500 characters and an epitaph of 1 to 1 000, private to its owner and the game
  master by default, shared with the campaign or the public, open until its character comes back, kept at a version.
- `CharacterEndings`: a character ended in a campaign its sheet joined, once at a time, 50 times at most, 5 000
  endings a campaign; its open ending; its history by date; cause and epitaph set or erased; shared; brought back not
  before its end, out of the memorial and back in play; an ending removed; every ending of a sheet or of an owner
  forgotten; a change that changes nothing keeps and tells nothing; no reward for an ending; no state kept between
  calls.
- `Viewer` and the memorial: the open endings of a campaign the game master, a member or an outsider reads, the latest
  first, by pages of 1 to 200, and their count.
- The events `CharacterEnded`, `EndingChanged`, `CharacterReturned` and `EndingRemoved`, by identifiers only, told once
  to a `Contract\EndingObserverInterface`.
- `Contract\EndingStoreInterface`, endings kept at a version with one open by sheet, and `Store\InMemoryEndingStore`
  for tests.
- The exceptions `InvalidEnding`, `EndingRefused`, `EndingNotFound` and `EndingConflict`, under
  `CharacterRetirementExceptionInterface`.
- A fuzz target of the frozen sheets read back, and a benchmark of a memorial page, a freeze and a read.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
