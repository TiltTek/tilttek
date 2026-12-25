# Database

Six tables, mapped by attributes on the read-only entities of `Tilttek\SessionSchedulerBundle\Domain\Model`:

| Table | Holds |
|---|---|
| `tilttek_session_scheduler_series` | A series: its campaign, its game master, its first session, its time zone, its RFC 5545 rule, its settings and its version. |
| `tilttek_session_scheduler_player` | The players of each series, by position. |
| `tilttek_session_scheduler_session` | A session: its series, its start, the occurrence it stands for, its status, its substitute and its version. |
| `tilttek_session_scheduler_reply` | What each member answered for a session. |
| `tilttek_session_scheduler_reminder` | The reminders handed over, until their session starts. |
| `tilttek_session_scheduler_feed` | The digest of the calendar address of each member. |

The players and the sessions go with their series, the replies and the reminders with their session. An application may
read the entities in DQL; it writes through `ScheduleChanges` only, since the stores do not go through the entity
manager.

The names of the campaigns and of the members are not kept: the tables hold their identifiers. The dates are in UTC, to
the second: a start with a fraction of a second is refused with `InvalidSchedule`.

## Writers at once

`DbalSessionStore` implements `Tilttek\SessionScheduler\Contract\SessionStore`. It compares the version in the `UPDATE`
itself, and writes the players or the replies that differ in the same transaction. A writer that finds another version,
an identifier taken, a deadlock or a lock held too long writes nothing and gets `ScheduleConflict`.

`ScheduleChanges` runs a whole change in one transaction, and makes it again on a conflict, five times at most:

```php
use Tilttek\SessionScheduler\SessionScheduler;

$moved = $changes->make(static fn (SessionScheduler $scheduler): array => $scheduler->postpone($session, 7, $gameMaster));
```

A postponement called on `SessionScheduler` itself is whole or refused as well, in the transaction of the store. It is not
made again on a conflict, and its events go as the library sends them.

When the application opens a transaction of its own around a change, the events are dispatched before that one ends, and
a deadlock marks it to be rolled back, since MySQL has already undone it. The exception of Doctrine then goes through in
place of `ScheduleConflict`: the application starts its whole transaction over.

## Members of several organisations

A member is known by their identifier alone in the whole tables. An application of several organisations keeps the schedule
of each in a database of its own.
