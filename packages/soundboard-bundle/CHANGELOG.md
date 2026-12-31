# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/soundboard-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.2-alpha.

### Changed

- Accepts `phil/ddd-bundle` 0.7, the minor version its main branch opens, as well as 0.5 and 0.6.

### Fixed

- The documentation and the comment of the Flex recipe install the recipes of the kit one at a time, and the
  documentation says that `symfony/http-client` is needed: the command named several at once, which `ux:install`
  refuses.

## 0.1.1-alpha - 2026-12-29

### Changed

- Requires `tilttek/soundboard` 0.2. Its loop spans, fades between tracks and loudness are not read by the player yet:
  an ambience and a playlist play as before.
- Accepts `phil/ddd-bundle` 0.6, the minor version its main branch opens, as well as 0.5.

## 0.1.0-alpha - 2026-12-26

### Added

- `TilttekSoundboardBundle` and its configuration: the soundboards of the tables, or the application's repository of
  them, the `TableAccess` that seats the current viewer, the base path or the `SourceUrls` of the audio files, the
  Mercure hub and its topics, the layout of the pages and the subdirectory of the UX kit; a sound out of its bounds
  fails the compilation of the container.
- `Domain\Soundboard`, on the vocabulary of `phil/ddd-bundle`: the board, up to 50 ambiences and 50 playlists by key;
  the game master alone starts and stops the ambiences and the music, a player plays the short sounds the board lets
  them play (`RemoteRefused`, `UnknownSound`, `InvalidValue`).
- `Application\SoundboardRemote`, `RemoteOrder` and `PlayerCue`: the presses of the remote control, read from its form,
  and the cue each one pushes; the listener is always the one `TableAccess` names, a hidden sound reaches the players
  without its name or emoji, a hidden track without its name, and a shuffled playlist is drawn once for everyone.
- `Infrastructure\Mercure\MercureCuePublisher` and `SoundboardSubscriptions`: the private topic of each table and the
  authorization cookie of its listeners; a hub that cannot be reached is logged. When the cookie cannot be made, for a
  hub on another domain than the page or without a token factory, the page is drawn without its live sound and the reason
  is logged as an error.
- The route `GET /soundboard/{table}/subscription`, which the player asks for a new authorization cookie before each
  connection: a game may last longer than the cookie, and a listener removed from the table is given none.
- The routes `GET /soundboard/{table}`, `GET` and `POST /soundboard/{table}/remote`, never cached; the remote control
  works without JavaScript, with a stateless CSRF token, and answers JSON to its Stimulus controller.
- `soundboard_player()`, `soundboard_remote()` and `soundboard_kit()`, drawn with the Card and Button recipes of the
  PHIL UX kit, in English and French, their texts read by `symfony/translation` and `symfony/yaml`, both required: the
  buttons take the variants `primary`, `secondary`, `outline` and `danger` of its Button; a status announces each cue,
  the volumes are labelled range inputs.
- The Stimulus controllers `player` and `remote`, tested by Node.js and served by AssetMapper: the ambience and the music
  go on apart, a track that cannot be read gives way to the next, a blocked sound is said, a volume holds during a fade,
  and a lost connection is opened anew without replaying what was missed.
- The Flex recipe, the fuzz target of the form of the remote control, the documentation in `doc/`, one file per
  topic, indexed by the README, `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
