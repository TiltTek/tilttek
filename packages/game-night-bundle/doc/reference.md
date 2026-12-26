# Reference

The classes, under `Tilttek\GameNightBundle`. What is marked `@internal` may change at any version.

| Class | What it is for |
|---|---|
| `Application\NightReader` | `night()`, `run()`, `runs()`, `meets()`, `runBy()`, `upcoming()`, `page()`, `count()`: the nights as a member may read them |
| `Application\NightForgetter` | `forget()`: takes a member out of every night |
| `Application\NightQuery` | `upcoming()`, `signedUp()`, `hostedBy()`, `all()`, `naming()`: which nights to read |
| `Application\Contract\NightAccess` | `member()`, `plans()`, `manages()`: who the viewer is |
| `Application\Contract\MemberDirectory` | `names()`, `hosts()`: the members |
| `Application\Contract\VenueDirectory` | `names()`, `open()`: the venues |
| `Application\Contract\GameIndex` | `titles()`, `search()`: the games |
| `Application\Contract\ClubLibrary` | `games()`: the games of the club |
| `Application\Contract\NightCatalog` | `page()`, `count()`, `delete()`: the nights of a query, one page at a time |
| `Domain\Model\NightRecord`, `TableRecord`, `RegistrationRecord`, `CandidateRecord` | The rows, to read in DQL |
| `Infrastructure\Doctrine\DbalNightStore` | The store of `tilttek/game-night`, and the `NightCatalog` |
| `Infrastructure\Privacy\GameNightPrivacy` | The module `tilttek_game_night` of `phil/privacy-bundle` |

The nights, the tables, the sign-ups and the suggestions are the classes of `tilttek/game-night`.

## The routes

Their names start with `tilttek_game_night_`:

| Route | Methods |
|---|---|
| `index`, `mine`, `hosted`, `night`, `suggestions` | GET |
| `manage`, `games` | GET |
| `plan`, `again`, `table_add`, `table_edit`, `played` | GET, POST |
| `register`, `withdraw`, `sit`, `vote`, `unvote` | POST |
| `publish`, `cancel`, `delete`, `table_remove`, `seat`, `unregister`, `propose`, `drop` | POST |
| `css` | GET, public |

## The refusals

| Code in the address | When |
|---|---|
| `stale` | The night changed under each of ten attempts. |
| `refused` | The library does not allow the change: the night has started, or is cancelled. |
| `signup` | The night is closed, its waiting list is full, or the sign-up has changed already. |
| `seat` | The table has no room, or the member holds no place. |
| `table` | The places taken would have no seat. |
| `publish` | The night is not a draft, has no table or has started. |
| `invalid` | A value is out of its bounds. |
| `game` | The catalogue does not offer the game. |
| `unconfirmed` | The box that confirms the change was not ticked. |

A game played that is refused says so on its form, never in the address.

## Twig

| Function | What it gives |
|---|---|
| `game_night_kit(component)` | The name of a component of the UX kit in the application. |
