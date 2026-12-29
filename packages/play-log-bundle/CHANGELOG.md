# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/play-log-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.0-alpha.

### Added

- `TilttekPlayLogBundle` and its configuration `tilttek_play_log`: the entity manager, the services of the application
  and the layout.
- `DbalPlayStore`, the store of `tilttek/play-log` on Doctrine: the plays, their seats and the refusals, each play
  written whole at its version.
- The pages where a member logs a play, corrects it, changes its game and deletes it; a form sent twice logs one play.
- The seats to confirm and those declined, with the refusals lifted. A play given to another group asks its players
  again, unless they agreed beforehand to that group, and says that a group they are not in reads it, without naming
  that group.
- The plays of a member and of their groups, by period, and the statistics of both.
- The plays of a member as CSV and JSON.
- The ports `PlayerAccess`, `PlayerDirectory`, `GameIndex` and `PlayCatalog`.
- The events of `tilttek/play-log`, dispatched by the event dispatcher of the application; a listener that fails is
  written to the log, and the next events still go.
- The export and the erasure of a member through `phil/privacy-bundle`.
- The texts of the pages in English and in French.
- `phil/ux-kit-bundle` is required, with its recipes `alert`, `badge` and `button` declared: the pages call them through
  `phil_ux_kit()`.
- The recipe says to give the catalogue of games first: the container does not build without it.
