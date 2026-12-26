# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/secret-rolls` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.4.0-alpha.

### Added

- `SecretRolls::decoy()` rolls a decoy, so that a commitment in the journal no longer tells the table that a roll that
  matters took place: its entry has the form and the size of any other, and its opening, sealed under the same
  commitment, says it is a decoy once revealed (`RollOpening::$decoy`). The openings and commitments of the other rolls
  are unchanged. An earlier version refuses a journal that reveals a decoy.

## Unreleased

The next version is 0.3.1-alpha.

### Changed

- The development requirements name `phil/bench`, which runs the benchmarks.

### Security

- Requires `tilttek/dice` 0.4.0-alpha, its latest security release; earlier versions are no longer accepted.
- `RollVerifier::verify()` wrote the published result as JSON twice before knowing whether it was the roll's: a huge one
  took as much memory again, and `verifyPublished()` threw a `JsonException` for one that is not UTF-8. The roll is now
  made again first, within the limits of the dice, and the result compared as it is.
- `SceneJournal::problems()` no longer copies the list of the problems at each roll revealed.

## 0.3.0-alpha - 2026-12-18

### Added

- Roll modes, `RollMode`, as Foundry VTT names them: public, game master (`/gmroll`), blind (`/blindroll`) and for
  oneself (`/selfroll`); `RollMode::fromCommand()` reads a chat command, its short forms included, and
  `RollMode::command()` writes it. `SecretRolls::roll()` takes the mode last, the game master's by default: a public
  roll is revealed at once, the others are committed alike and revealed alike. A roll for oneself names its roller.
- `SecretRolls::view()`: what a person is shown of a roll — its opening once revealed, or before when its mode shows it
  to them. A blind roll is shown to no one, the game master included, until it is revealed.
- The committed entry of the journal publishes the mode with the commitment, and its hash covers it, so that the mode
  cannot be changed afterwards. `HiddenRoll` keeps its mode, and writes it in `toArray()`.

### Changed

- An entry written before the modes keeps its hash and reads with no mode; a hidden roll stored before them reads as
  the game master's.

## 0.2.4-alpha - 2026-12-08

### Added

- `SecretRolls` takes a PSR-20 clock, last: the moment of a roll given none, of a reveal and of a closing. Symfony's
  global clock, `Clock::get()`, by default, no longer the system's time. `psr/clock` and `symfony/clock` are required.

## 0.2.3-alpha - 2026-11-24

### Changed

- `tilttek/dice` 0.3 required: 0.2 is no longer accepted.

## 0.2.2-alpha - 2026-11-20

### Changed

- `tilttek/dice` 0.2 or 0.3 required: 0.1 is no longer accepted.

## 0.2.1-alpha - 2026-11-17

### Changed

- `tilttek/dice` 0.3 accepted as well as 0.1 and 0.2.

## 0.2.0-alpha - 2026-11-14

### Added

- `JournalHead`: where a scene's journal stands without its entries — its length, the hash of its last entry, whether
  it is closed —, and the head once an entry is appended.

### Changed

- `SecretRollStore` gains `head()`, which the store keeps as it appends; a store of the application implements it.
- `SecretRolls::roll()` and `close()` read the head of the journal instead of the whole journal, so that a roll no
  longer costs more as the scene grows; the journal, its chain of hashes and its commitments are unchanged.
- `tilttek/dice` 0.2 accepted as well as 0.1.

## 0.1.0-alpha - 2026-11-13

### Added

- `SecretRolls`: hidden rolls scene by scene, rolled with `tilttek/dice` from a seed of 32 bytes drawn from a secure
  source, the roll's identifier — derived from its scene and its position — as the client seed; the opening sealed in
  the store and its commitment appended to the scene's public journal; reveals in the order given, each roll once,
  nothing appended when one roll is refused; the closing of a scene with a partial, empty or total reveal, the rolls
  not revealed staying withheld and revealable later; a scene full at 4 999 entries.
- `HiddenRoll`, `RollOpening` and `RollCommitment`: the sealed roll with its roller and time, its opening — expression
  in canonical form, rounding, seed, result and context —, and the SHA-256 of the canonical JSON of the opening,
  compared in constant time; openings and hidden rolls written and read back as plain values, a field not known
  refused.
- `RollVerifier`: an opening checked against the commitment published, its expression read within the limits of the
  dice and in canonical form, and rolled again from its seed to the result revealed; `verifyPublished()` for data as
  published.
- `Journal\SceneJournal`, `Journal\JournalEntry` and `Journal\EntryKind`: the public journal of a scene, each entry
  chained to the one before by its SHA-256; its state, its revealed openings and its withheld rolls; `problems()`, every
  fault of a journal in a sentence; the JSON export a player downloads and checks alone, read back within 32 MiB and 64
  levels.
- `Contract\SecretRollStore` and `Contract\JournalPublisher`, with `Store\InMemorySecretRollStore` and
  `Store\NoPublisher`: the journals and the sealed rolls kept by the application, an entry out of place refused as a
  concurrent write, each entry pushed to the table.
- `Exception\SecretRollsException`, with `InvalidSecretRoll`, `SecretRollRefused` and `JournalConflict`.
- Fuzz targets for the verification of an opening and for a published journal, and benchmarks of a roll, a
  verification and the check of a scene of 500 rolls.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
