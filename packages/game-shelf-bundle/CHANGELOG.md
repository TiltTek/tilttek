# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/game-shelf-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.1-alpha.

### Changed

- `tilttek/game-night` 0.3 is accepted as well as 0.2.

## 0.1.0-alpha - 2026-12-29

### Added

- `TilttekGameShelfBundle` and its configuration `tilttek_game_shelf`: the entity manager, the services of the
  application, the kinds of games imported, and the layout.
- `DbalShelfStore`, the store of `tilttek/game-shelf` on Doctrine: the shelves, their copies, their wishes and their
  notes, each shelf kept at its version.
- The pages of a member: their copies by status, their wishlist and its order, their notes, a search of the catalogue,
  and who sees what. A page that works without JavaScript asks to confirm before a copy, a wish or a note is removed.
- The shelf and the wishlist of another member, as far as they show them.
- The choice to show one's games at the game nights, apart from the visibility of the shelf, with `NightGames` and an
  adapter for `tilttek/game-night`.
- The import of a collection exported from BoardGameGeek or RPGGeek, and the CSV files of a shelf. The synchronization is
  refused for a file read in part: the report says that nothing was removed, and names the row at fault. Two copies of a
  game hold nothing back. A file that says 0 plays keeps those typed in a note.
- "Remove all my copies", with a page that asks to confirm: an empty file never empties a shelf.
- The ports `ShelfAccess`, `MemberDirectory`, `GameIndex` and `ShelfRegistry`.
- The events of `tilttek/game-shelf`, sent through the event dispatcher of the application; a listener that fails is
  logged and does not stop the others.
- The export and the erasure of a member through `phil/privacy-bundle`, and `ShelfForgetter` without it.
- The texts of the pages in English and in French.
- The recipe says to give the catalogue of games first: the container does not build without it.
