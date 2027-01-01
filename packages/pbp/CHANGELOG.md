# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/pbp` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.4.0-alpha.

### Added

- `PlayByPost::skipTurn()` takes the turn the game master saw, its player and its start: when another turn has begun since,
  it passes none and raises `Exception\TurnChanged`, which says who plays now. Without them, it passes whichever turn it
  is, as before.

## 0.3.0-alpha - 2026-12-29

A store of the application keeps `Scene::$summary`.

### Added

- `PlayByPost::summarize()`, `Scene::$summary` and `Scene::summarized()`: where the story of a scene stands, in 2,000
  bytes at most, written by the game master and read by everyone in the scene. An archived scene may be summarized too,
  and `openScene()` takes the summary of a new one.

## 0.2.2-alpha - 2026-12-26

### Security

- Requires `tilttek/dice` 0.4.0-alpha, its latest security release; earlier versions are no longer accepted.

## 0.2.1-alpha - 2026-12-22

### Fixed

- A turn lasts the time set around a change of time, when the clock runs in a timezone that has one: it was an hour off.

## 0.2.0-alpha - 2026-12-16

`PlayByPost::declareAbsence()` takes the moment of the declaration,
`PlayByPost::MAX_ABSENCES` gives way to `PlayByPost::MAX_ABSENCES_AHEAD`, and `Scene::reopened()` takes the
participants.

### Security

- A member taken out of a scene, or unseated from the game, no longer edits their posts in it: `PlayByPost::edit()`
  checks that the author is the game master or a seated player in the scene before it reads the post (audit T-11).
- A player unseated while a scene was archived no longer comes back with it: `PlayByPost::reopen()` keeps only the
  participants still seated, the turn passing to whoever holds the place of one who left, and `post()`, `edit()`,
  `thread()` and `scenes()` refuse a member no longer seated, as a whisper names no such recipient (audit T-12).
- `PlayByPost::post()` and `PlayByPost::edit()` bound the body to 20,000 bytes before they read its dice, and the
  reading stops at the 21st roll instead of matching every tag of the body first (audit T-55).
- `PlayByPost::scenes()` gives a player each scene as they read it, through `Scene::readAs()`: the count of posts of
  their thread, the last post they read or the last reopening, and no revision. A whisper to others no longer shows in
  their counters (audit T-88).
- Absences no longer fill a game: each member keeps 20 not over yet, the game master too, an absence already over is
  refused, and declaring again an absence the member keeps gives the one kept, rather than a shared quota of 1,000 that
  one player could use up for every other (audit T-91).

### Added

- `Absence::sameAs()` and `Scene::readAs()`.

### Changed

- `PlayByPost::declareAbsence()` takes the moment of the declaration, and `PlayByPost::MAX_ABSENCES_AHEAD` (20 per
  member) replaces `PlayByPost::MAX_ABSENCES` (1,000 per game).
- `Scene::reopened()` takes the participants of the scene taken up again.

## 0.1.0-alpha - 2026-12-11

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
