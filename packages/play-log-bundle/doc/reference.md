# Reference

The classes, under `Tilttek\PlayLogBundle`. What is marked `@internal` may change at any version.

| Class | What it is for |
|---|---|
| `Application\PlayReader` | `play()`, `logged()`, `page()`, `count()`, `recentGames()`, `readsGroup()`: the plays as a member may read them |
| `Application\Contract\PlayerAccess` | `member()`, `groups()`: who the viewer is |
| `Application\Contract\PlayerDirectory` | `names()`, `companions()`: the members |
| `Application\Contract\GameIndex` | `titles()`, `search()`: the games |
| `Application\Contract\PlayCatalog` | `page()`, `count()`: the plays of a query, one page at a time |
| `Domain\Model\PlayRecord`, `SeatRecord`, `RefusalRecord` | The rows, to read in DQL |
| `Infrastructure\Doctrine\DbalPlayStore` | The store of `tilttek/play-log`, and the `PlayCatalog` |
| `Infrastructure\Privacy\PlayLogPrivacy` | The module `tilttek_play_log` of `phil/privacy-bundle` |

The plays, the seats, the queries and the statistics are the classes of `tilttek/play-log`.

## The routes

Their names start with `tilttek_play_log_`:

| Route | Methods |
|---|---|
| `index`, `recorded`, `group`, `play`, `export` | GET |
| `statistics`, `group_statistics` | GET |
| `pending`, `declined` | GET |
| `add`, `game` | GET |
| `create`, `edit` | GET, POST |
| `confirm`, `decline`, `lift`, `delete` | POST |
| `css` | GET, public |

## The refusals

| Code in the address | When |
|---|---|
| `stale` | The play changed since the page was shown. |
| `refused` | The library does not allow the change: a hidden game, a member who declined. |
| `invalid` | A value is out of its bounds. |
| `game` | The catalogue does not have the game. |
| `unconfirmed` | The box that confirms the deletion was not ticked. |

## Twig

| Function | What it gives |
|---|---|
| `play_log_kit(component)` | The name of a component of the UX kit in the application. |
