# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/west-marches` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.0-alpha.

### Added

- `GameMaster`: a member of the group of game masters, active or stepped back.
- `Character` and `CharacterStatus`: a character of the roster, its player, level, gold and status, saved over the
  revision it was read at.
- `Outing`, `OutingStatus` and `Signup`: an outing proposed, scheduled, played or cancelled, and its party, each
  character with the player who played it then.
- A range of levels advised on an `Outing`, `minLevel` and `maxLevel`, which refuses no signup; `Outing::suits()` tells
  whether a level is within it.
- A waiting list of 50 characters at most on an outing whose party is full: `joinWaitingList()`, `leaveWaitingList()`,
  `waitingList()`, which gives each `WaitingCharacter` with the last outing of its player, and `admit()`, by the game
  master. `signUp()` is refused while others wait.
- `GameMasterRewards` and `WestMarches::rewards()`: the gold and the levels each game master has given, in total and by
  character.
- `CharacterOutcome` and `OutingReport`: what each character brought back, the regions found and the notes the players
  do not read.
- Texts of several lines take the line breaks a browser sends: a `"\r\n"` is kept as `"\n"`.
- `Region` and `MapRegion`: the shared map, prepared by the game masters and uncovered by the outings.
- `GameMasterLoad` and `Perspective`.
- `WestMarches`: add and retire game masters; add, retire and hand over characters; add regions; propose, join, leave,
  take, hand over, move and cancel outings; report them; read the board, the roster, the reports, the outings of a
  character, the map and the load of the group; an optional limit of outings held by one game master.
- `correctCharacter()`, `correctRegion()`, `correctOuting()` and `correctReport()`: an active game master corrects a
  name, a region, an outing or a report, given the revision they read; the gold, the levels, the deaths and the regions
  found already counted never move.
- `Contract\WestMarchesStoreInterface`, which saves a character, an outing, a region or a report only over the revision
  it was read at, a signup with its outing and its character, and a report all or none, and
  `Store\InMemoryWestMarchesStore`.
- `Exception\WestMarchesExceptionInterface`, `Exception\InvalidWestMarches`, `Exception\MarchesConflict`,
  `Exception\NotAGameMaster`, `Exception\OutingNotFound`, `Exception\CharacterNotFound` and
  `Exception\RegionNotFound`.
- A fuzz target, `marches`.
- The package skeleton: `composer.json`, `phil-dev.php` and `composer-dependency-analyser.php`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
