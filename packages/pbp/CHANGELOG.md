# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/pbp` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## 0.1.0-alpha - 2026-12-15

### Added

- `Game`: a game played by post, its game master, its pace, how long a quiet scene stays open, and whether a post may
  carry links.
- `Player`: a member seated at the game with the character they play, linked to its sheet.
- `Absence`: an absence declared ahead.
- `Scene`, `SceneStatus` and `TurnMode`: a scene thread, its participants, its turn and its revision.
- `Post`, `PostKind` and `Roll`: a post in character, an emote, a post out of character or a whisper, with the dice it
  rolled; edited or hidden in place.
- `Turn` and `PaceStatus`.
- `PlayByPost`: create games; seat and unseat players; declare absences; open scenes, invite players and take them
  out; post, edit and hide; read a thread as a member reads it; read and skip turns; archive, reopen and archive the
  quiet scenes; read where each player stands against the pace. Dice written `[roll]...[/roll]` roll through
  tilttek/dice when a post is sent.
- `Contract\PbpStoreInterface`, which saves a scene only over the revision it was read at and a post with its scene
  both or neither, and `Store\InMemoryPbpStore`.
- `Exception\PbpExceptionInterface`, `Exception\InvalidPbp`, `Exception\PbpConflict`, `Exception\NotAllowed`,
  `Exception\GameNotFound`, `Exception\SceneNotFound` and `Exception\PostNotFound`.
- A fuzz target, `pbp`.
- The package skeleton: `composer.json`, `phil-dev.php` and `composer-dependency-analyser.php`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
