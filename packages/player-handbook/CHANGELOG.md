# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/player-handbook` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.0-alpha.

### Added

- `PlayerHandbook::sectionFor()`: one section as the player reads it, for a link that leads straight to it. Who may read
  it is checked again each time, and the refusal, `HandbookNotFound::forSection()`, is the same for a hidden section and
  for one that does not exist.

## 0.1.0-alpha - 2026-12-15

### Added

- `SectionKind`: house rules, setting, character options and safety tools.
- `Audience`: who reads a section, the game master only unless it says otherwise, every player or the ones named.
- `Attribution`: the source and the licence of a section's text.
- `Section`: a section, its key kept from one edition to the next, its title, body, audience and attribution; no
  control or bidirectional characters.
- `Edition`: a published edition, its sections in reading order, who published it and when, and a note for the game
  master only.
- `PlayerView`: an edition as one player reads it, and the attributions of what they read.
- `Change`, `ChangeKind` and `Changes`: the sections added, revised and removed for a player between two editions,
  among the ones they may read.
- `PlayerHandbook`: publish an edition, refused when it changes nothing or comes before the one in force; read it as
  the game master or as a player; the changes since the last edition a player read; mark an edition read; forget a
  player.
- `Contract\HandbookStoreInterface`, which publishes an edition only right after the latest it keeps, and
  `Store\InMemoryHandbookStore`.
- `Exception\PlayerHandbookExceptionInterface`, `Exception\InvalidHandbook`, `Exception\HandbookConflict` and
  `Exception\HandbookNotFound`.
- A fuzz target, `handbook`.
- The package skeleton: `composer.json`, `phil-dev.php` and `composer-dependency-analyser.php`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
