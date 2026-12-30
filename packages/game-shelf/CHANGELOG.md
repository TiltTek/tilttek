# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/game-shelf` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.3.0-alpha.

### Added

- `GameShelves::removeAll()` removes every copy of a shelf at once, those entered by hand included, and keeps the wishes
  and the notes. It takes the version of the shelf the member saw, so that a copy placed since is not removed unseen. An
  empty file still empties nothing.
- `ShelfImport::$synchronizationRefused` says that a synchronized import moved no copy, and `ShelfImport::$unreadRows`
  names the first rows of the file in error: tell the member that nothing was removed, and why.

### Changed

- Requires `tilttek/game-catalog` 0.1.2, which reads two copies of a game: such a file synchronizes the shelf, where it
  was held back as in error.

### Fixed

- Importing a file that says 0 plays no longer replaces the plays a member typed in their note: a collection gives 0 for
  every game when its member logs no play.
- A synchronized import moved to previously owned the games of the rows it could not read — a whole collection, when its
  statuses were written in a way the reader refuses. A file with a row in error, or in which no game was read, now adds
  and updates only.

## 0.2.1-alpha - 2026-12-26

### Security

- Requires `tilttek/game-catalog` 0.1.1-alpha, its latest security release; earlier versions are no longer accepted.
- A CSV cell that starts with one of the signs `=`, `+`, `-` and `@` in full width, which some spreadsheets read as
  the ASCII ones, is written after an apostrophe too: it could run as a formula.

## 0.2.0-alpha - 2026-12-18

`GameShelves::bringable()` no longer reads a private shelf.

### Security

- `GameShelves::bringable()` gave the games of every member named, whatever the visibility of their shelf: the
  suggestions of a game night, which name who can bring each game, revealed the games held on a private shelf. Only the
  shelves their members show to the other signed-in members are now read; a private shelf gives nothing (audit T-74).

## 0.1.0-alpha - 2026-11-27

### Added

- `Shelf`: a member's shelf, its copies, its wishes in the member's order and its private notes, bounded and checked
  whole at each change.
- `Copy` and `CopyStatus`: a box by its own identifier, owned, previously owned, preordered or for trade, with its
  edition, its location and whether it can be brought to a game night.
- `Wish`, `WishKind` and `WishLevel`: a game wished, wanted to buy, wanted in trade or wanted to play, at a level from
  "must have" to "don't buy this", moved before or after another wish.
- The wishlist, by level then in the member's own order.
- `Note`: a member's rating, comment, tags and plays of a game, private to them.
- `Visibility`, `Viewer` and `ShelfView`: the shelf and the wishlist private until the member shows them, the notes and
  the location of a copy never shown to another viewer.
- `GameShelves`: copies, wishes and their order, notes, visibility, and the games of the catalogue checked; it keeps
  no state between calls.
- `GameShelves::import()` and `ShelfImport`: a collection file read by `tilttek/game-catalog` imported as copies,
  wishes and plays, and imported again without touching the copies entered by hand.
- `ImportMode::Synchronize` and `Copy::$imported`: an import that moves the imported copies the file no longer names to
  previously owned, never the copies entered by hand nor those of the games the import left out.
- `GameShelves::bringable()` and `BringableGame`: the games the members can bring to a game night, for a game night's
  port to adapt.
- The events `CopyAdded`, `CopyRemoved`, `CopyOfferedForTrade`, `CopyWithdrawnFromTrade`, `GameWished` and
  `WishWithdrawn`, by identifiers only, told once to a `Contract\ShelfObserver`; a fact the observer fails on does not
  stop the others, and the first exception is raised again once every fact is told.
- `Export\ShelfCsv`: the copies, the wishlist and the notes of a view as CSV, with formula cells written as text.
- `Contract\ShelfStore`, kept at a version, and `Store\InMemoryShelfStore` for tests.
- The exceptions `InvalidShelf`, `ShelfRefused` and `ShelfConflict`, under `ShelfException`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
