# Exceptions

Every exception of the library implements `Exception\SchedulerException`: catch it to catch them all.

| Exception | Raised when |
|---|---|
| `Exception\InvalidSchedule` | A value is out of its shape or its bounds: an identifier, the players, the minutes, the quorum, the notice, the reminder, a version, the replies, the dates of a proposal, a limit, a count, the days of a postponement, the cap, a window that ends before it starts, a window of reminders longer than 31 days, or a read going on after a session given without its start. |
| `Exception\ScheduleRefused` | The scheduler does not allow the change: a new series is not at version 0 or has the identifier of a kept one, the member is not the series' game master, a change moves a series to another campaign, a new player is the substitute of a session to come, a start is past, a session of the series stands for that start or starts then already, the session is not planned or has started, a postponement would move more than 100 sessions or put two at the same moment, a session is held before it starts or by someone who runs neither it nor its series, a substitute is a player, the member neither plays nor runs the session, the member reached the cap, a held session is replaced, or no day is free for a replacement. |
| `Exception\ScheduleNotFound` | No series or no session has the identifier. |
| `Exception\ScheduleConflict` | The series or one of its sessions changed since it was read, or a change of a series is not on the version read: read it again and make the change anew. |

A rule `phil/recurrence` cannot read raises its `InvalidRule` before a series is built. Nothing is kept when the
library raises an exception, except by `plan()`, which keeps each session as it goes: a conflict on one leaves those
before it kept, and calling it again goes on.

An exception of the observer comes after the write: the change is kept, as
[the observer](extension-points.md#the-observer-and-its-events) says. Read the series again before calling `postpone()`
anew: it would move once more the sessions already postponed.
