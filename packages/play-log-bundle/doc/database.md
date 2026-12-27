# Database

Three tables, mapped by attributes on the read-only entities of `Tilttek\PlayLogBundle\Domain\Model`:

| Table | Holds |
|---|---|
| `tilttek_play_log_play` | A play: its identifier, its game, who logged it, how it ended, its date in UTC, its length, its group, its place and its version. |
| `tilttek_play_log_seat` | The seats of each play, by position: the member when there is one, the score, the win and the confirmation. |
| `tilttek_play_log_refusal` | The members who declined their seat of a play. |

The last two go with their play. An application may read the entities in DQL; it writes through `PlayLog` only, since
the store does not go through the entity manager.

The names of the games and of the members are not kept: the tables hold their identifiers.

## Writers at once

`DbalPlayStore` implements `Tilttek\PlayLog\Contract\PlayStore`. It compares the version in the `UPDATE` itself, and
writes the seats and the refusals in the same transaction. A writer that finds another version, an identifier taken, a
deadlock or a lock held too long writes nothing and gets `PlayConflict`.

A play is read with its seats and its refusals in one statement: a member who has just declined is never read as holding
the seat.

When the application opens a transaction of its own around the log, the events are dispatched before that one ends, and
a deadlock marks it to be rolled back, since MySQL has already undone it.

## What a reading costs

A list reads one page of plays. The statistics read up to 10,000 plays, 200 at a time, for each request, and so does an
export: limit how often a member may ask for one, as the application limits its other costly pages.

## Members of several organisations

A play, a member and a group are known by their identifier alone in the whole table. An application of several
organisations gives each member and each group an identifier unique among them all.
