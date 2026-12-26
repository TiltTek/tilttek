# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/murder-mystery` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.3.0-alpha.

### Added

- `MurderMystery::castLate()` gives a latecomer an optional character nobody plays, between the first round and the
  reveal.
- `MurderMystery::replace()` and `Party::withReplacement()` give the role of a guest who left to a newcomer. The
  newcomer reads the booklet and the clues of that role alone; the guest who left no longer sees the party, and their
  accusation goes with them.
- `HostGuide`, `Mystery::$guide` and `MurderMystery::guide()`: an opening to read aloud and a guide for each round, read
  by the host only. It holds neither the solution, nor the booklets, nor the clues, so that it can be printed.

## 0.2.1-alpha - 2026-12-22

### Changed

- Requires `tilttek/puzzle-builder` 0.2, the minor version published on 2026-12-18, and no earlier one.

## 0.2.0-alpha - 2026-12-16

`accuse()` returns an `Accusation` instead of a `Party`.

### Security

- `accuse()` returns the accusation kept, no longer the whole party: a guest read there the accusations of the other
  guests, which only the host reads before the reveal. The host reads them with `party()` (audit T-27).

## 0.1.0-alpha - 2026-12-11

### Added

- `Character`: a role of the script, what every guest knows of it, its booklet by round, whether optional.
- `Clue`: a clue handed out as its round opens or by the host, to every guest or to one character.
- `Accusation`: the culprit, and the weapon and the motive when the script asks; as the solution, the
  tilttek/puzzle-builder check of the guesses, compared in constant time.
- `Mystery`: the script, checked as a whole, and the puzzle-builder scenario whose finale is the accusation, opened by
  the host, with the riddles of the evening.
- `Party` and `PartyStage`: an evening, from the casting through the rounds and the accusations to the reveal.
- `Booklet` and `Reveal`: what a player reads, and the solution with whose accusation was right.
- `MurderMystery`: plan a party; hand out, take back and suggest roles from the guests' wishes; start, open the rounds,
  hand out clues; read a booklet, print them all, read the clues received; accuse, reveal and read the result; each
  guest sees only their own.
- `Contract\MysteryStoreInterface`, which saves a party only over the revision it was read at, and
  `Store\InMemoryMysteryStore`.
- `Exception\MysteryExceptionInterface`, `Exception\InvalidMystery`, `Exception\MysteryConflict`,
  `Exception\NotAllowed`, `Exception\MysteryNotFound` and `Exception\PartyNotFound`.
- A fuzz target, `party`.
- The package skeleton: `composer.json`, `phil-dev.php` and `composer-dependency-analyser.php`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
