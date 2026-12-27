# Database

Four tables, mapped by attributes on the read-only entities of `Tilttek\GameNightBundle\Domain\Model`:

| Table | Holds |
|---|---|
| `tilttek_game_night_night` | A night: its identifier, its start and its end in UTC, its venue, its host, its status and its version. |
| `tilttek_game_night_table` | The tables of each night, by position: the seats, the game and who leads it. |
| `tilttek_game_night_registration` | The sign-ups of each night, in their order: the member, their guest or not, whether they wait, their table and their vote. |
| `tilttek_game_night_candidate` | The games proposed to the vote of each night, by position. |

The last three go with their night. An application may read the entities in DQL; it writes through `GameNights` only,
since the store does not go through the entity manager.

The names of the games, of the members and of the venues are not kept: the tables hold their identifiers.

## Writers at once

`DbalNightStore` implements `Tilttek\GameNight\Contract\NightStore`. It compares the version in the `UPDATE` itself, and
writes the tables, the sign-ups and the votes that differ in the same transaction. A writer that finds another version,
an identifier taken, a deadlock or a lock held too long writes nothing and gets `NightConflict`. The pages make the
change again on the night as it became.

They try ten times at most, after pauses drawn at random within a bound that doubles from 25 to 400 milliseconds: when
many members sign up at the opening of a night, attempts made at once would meet again and again. In a measure of fifty
sign-ups at the same moment, on MySQL and on PostgreSQL, none was turned away: half were answered within half a second,
and the last within a second and a half. The places go to those whose change is written first, which is not always the
order of the clicks.

`GameNights` alone makes one attempt: code of the application that changes a night while members sign up catches
`NightConflict` and starts over from the night it reads anew. In a transaction that reads a single moment (`REPEATABLE
READ`), only a new transaction reads the change.

A night is read in several statements. Its version is read again after the last one, and the reading starts over when it
moved: no night is a mix of two versions.

When the application opens a transaction of its own around a change, the events are dispatched before that one ends, and
a deadlock marks it to be rolled back, since MySQL has already undone it. The store then throws the exception of
Doctrine in place of `NightConflict`: the application starts its whole transaction over.

## Removing a night

`NightCatalog::delete()` removes a night with all it holds, without an event. The pages remove drafts only.

## Members of several organisations

A night and a member are known by their identifier alone in the whole table, and `/upcoming` lists every published
night. An application of several organisations keeps the nights of each in a database of its own.
