# Reference

The classes, under `Tilttek\GameShelfBundle`. What is marked `@internal` may change at any version.

| Class | What it is for |
|---|---|
| `Application\Sharing` | `share()`: who sees the shelf, the wishlist and the games for the nights |
| `Application\CollectionImports` | `import()`: brings a collection file to a shelf |
| `Application\ImportReport`, `SyncRefusal` | What an import did, and why it was not synchronized |
| `Application\NightGames` | `of()`: the games members can bring to a night |
| `Application\WishOrder` | `up()`, `down()`: moves a wish within its level |
| `Application\ShelfForgetter` | `forget()`: removes the shelf of a member |
| `Application\Contract\ShelfAccess` | `member()`, `opens()`: who the viewer is |
| `Application\Contract\MemberDirectory` | `names()`: the members |
| `Application\Contract\GameIndex` | `titles()`, `search()`: the games |
| `Application\Contract\ShelfRegistry` | `showsAtNights()`, `showAtNights()`, `bringable()`, `delete()`: what the bundle keeps beside the store of the library |
| `Domain\Model\ShelfRecord`, `CopyRecord`, `WishRecord`, `NoteRecord` | The rows, to read in DQL |
| `Infrastructure\Doctrine\DbalShelfStore` | The store of `tilttek/game-shelf`, and the `ShelfRegistry` |
| `Infrastructure\Night\MemberShelves` | The `ShelfReader` of `tilttek/game-night` |
| `Infrastructure\Privacy\GameShelfPrivacy` | The module `tilttek_game_shelf` of `phil/privacy-bundle` |

The shelves, the copies, the wishes and the notes are the classes of `tilttek/game-shelf`.

## The routes

Their names start with `tilttek_game_shelf_`:

| Route | Methods |
|---|---|
| `mine`, `wishes`, `notes`, `games`, `imported`, `export` | GET |
| `member`, `member_wishes` | GET |
| `copy_add`, `copy_edit`, `wish`, `note`, `sharing`, `import` | GET, POST |
| `mine_remove`, `copy_remove`, `wish_remove`, `note_remove` | GET to confirm, POST |
| `wish_up`, `wish_down` | POST |
| `css` | GET, public |

## The refusals

| Code in the address | When |
|---|---|
| `stale` | The shelf changed under each of five attempts. |
| `refused` | What the member changes is no longer on the shelf, or the shelf is full: 5000 copies, 1000 wishes, 5000 notes. |
| `invalid` | A value is out of its bounds. |

A form says its refusals on its own page, never in the address: these three, a game the catalogue no longer holds, and a
collection file that cannot be read.
