# Database

Four tables, mapped by attributes on the read-only entities of `Tilttek\GameShelfBundle\Domain\Model`:

| Table | Holds |
|---|---|
| `tilttek_game_shelf_shelf` | A shelf: its member, who sees it, who sees the wishlist, whether its games are shown at the nights, and its version. |
| `tilttek_game_shelf_copy` | The copies of each shelf, by position: the game, one column per status, the edition, the location, whether it may leave the house and whether it was imported. |
| `tilttek_game_shelf_wish` | The wishes of each shelf, in the member's order: the game, one column per kind and the level. |
| `tilttek_game_shelf_note` | The notes of each shelf: the game, the rating, the comment, the tags and the plays. |

The last three go with their shelf. An application may read the entities in DQL; it writes through `GameShelves` only,
since the store does not go through the entity manager. A query that names members, such as who offers a game for trade,
checks `shelfVisibility` itself.

The titles of the games and the names of the members are not kept: the tables hold their identifiers.

## Writers at once

`DbalShelfStore` implements `Tilttek\GameShelf\Contract\ShelfStore`. It compares the version in the `UPDATE` itself, and
writes the rows that differ in the same transaction. A writer that finds another version, a shelf created meanwhile, a
deadlock or a lock held too long writes nothing and gets `ShelfConflict`. The pages make the change again on the shelf
as it has become.

A shelf is read in several statements. Its version is read again after the last one, and the reading starts over when it
moved: no shelf is a mix of two versions.

When the application opens its own transaction around a change, the events go before that transaction ends, and a
deadlock marks it to be rolled back, since MySQL has undone it already. The store then throws the exception of Doctrine
instead of `ShelfConflict`: the application starts its whole transaction again.

The choice for the game nights is written apart, without a version: the last writer wins.

## Members of several organisations

A member is known by their identifier alone in the whole table. An application of several organisations keeps the
shelves of each in its own database, or gives a member one shelf for all of them.
