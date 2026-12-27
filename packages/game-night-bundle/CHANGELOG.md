# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/game-night-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.0-alpha.

### Added

- `TilttekGameNightBundle` and its configuration `tilttek_game_night`: the entity manager, the services of the
  application, the venues and the layout.
- `DbalNightStore`, the store of `tilttek/game-night` on Doctrine: the nights, their tables, their sign-ups and their
  votes, each night kept at its version.
- The pages of a member: the nights to come and their own, a place alone or with a guest, the waiting list, a table and
  a vote.
- The pages of a host: a draft, its publication, its tables, the games proposed, who sits where, the cancellation, and
  another night like one they ran.
- The games suggested for a table or a number of players, among those of the club and those the members can bring.
- The games played, sent to the play log of the application; a form sent twice sends one play.
- The ports `NightAccess`, `MemberDirectory`, `VenueDirectory`, `GameIndex`, `ClubLibrary` and `NightCatalog`.
- The events of `tilttek/game-night`, dispatched by the event dispatcher of the application; a listener that fails is
  logged and does not stop the next ones.
- The export and the erasure of a member through `phil/privacy-bundle`, and `NightForgetter` without it.
- The texts of the pages in English and in French.
- `phil/ux-kit-bundle` is required, with its recipes `alert`, `badge` and `button` declared: the pages call them through
  `phil_ux_kit()`.
- The recipe says to give the catalogue of games first: the container does not build without it.
