# Attendance and reminders

## Coming and absent

A member answers for a session with `confirm($session, $member)` or `absent($session, $member)`: a player of the series
or the game master who runs the session — the substitute when one is assigned. The session is planned and has not
started. Answering again the same way changes nothing; a member changes their answer by giving the other one.
A member who leaves the series, or no longer runs the session, loses their reply, and answers again if they return.

| Reply | Meaning |
|---|---|
| none | The member has not answered: they count as coming for the quorum. |
| `Reply::Coming` | They said they are coming. |
| `Reply::Absent` | They said they are absent at least the series' notice before the session. |
| `Reply::AbsentLate` | They said it later than the notice: recorded all the same, for the game master to decide. |

An absence is late when the moment it is announced is after the session's start less the notice; announced exactly at
the notice, it is not late. The game master who runs the session says they are absent too: the session then waits for a
substitute, or to be cancelled, and the observer is told `GameMasterAbsent`.

## The quorum

The players not absent from a session are counted against the series' quorum. When an absence brings them below it,
the observer is told `QuorumLost`; when a player coming brings them back to it, `QuorumRestored`. Each is told once, at
the change. The session is never cancelled on its own: the game master decides.

## The cap of upcoming sessions

`SessionScheduler` takes `maxComing`, 1 to 100: the most planned sessions starting after now a member may say they are
coming to, in every series. A member at the cap is refused; confirming a session they already come to is not counted
again. Only the sessions the member still plays in or runs count: a player removed from a series, or a game master who
handed it over, no longer has its sessions held against the cap; a substitute has those they run. Without it, there is
no cap.

## Proposing dates

`propose($series, $candidates, $by)` puts 1 to 20 distinct starts after now to the game master and the players, for a
first session or one to add. `proposeReplacement($session, $through, $by, $count = 7)` puts the days from tomorrow
through a moment, at the series' time of day on its wall clock, on which no other planned session of the series starts
— 1 to 20 of them, from at most 366 days walked — to replace a planned or cancelled session; a held session is not
replaced. A session later on the last day takes that day too. When the clocks skip the time of day, the start of that
day is an hour later, and the next days keep the series' time.

Both build a `DateProposal`, its dates the earliest first, give it to the `Contract\DateProposer` and return it. The
answer comes back later: the application calls `add()` or `reschedule()` with the date chosen, which is refused when a
session of the series took that start meanwhile: the members choose another.

## Reminders

`reminders($after, $through, $cursor = null)` gives a `ReminderPage` of the reminders due after one moment through
another, a window of at most 31 days. A reminder is due the series' `reminder` hours before a
planned session; a series without one has none. Each `Reminder` names the series, the session, its start, when the
reminder is due, and the members to remind: the game master who runs the session, then the players, without those who
said they are absent.

A page holds at most 1000 reminders: the store's `toRemind()` gives only the planned sessions whose reminder is due in
the window, by start then by identifier, so that the sessions of a series without a reminder, or not due yet, never
take up a page. When the window holds more, the page's `next` is a `ReminderCursor`, the session the read stopped at:
passed back with the same window, it gives the next page; on the last page, it is null.

Within a page, the earliest due comes first. The pages follow the start of the sessions, not the moment their reminders
are due: when series have different `reminder` hours, a later page may hold a reminder due earlier. A task that sends
them in order reads every page first.

The scheduler keeps nothing between calls: the application's scheduled task reads every page of its window, then passes
the end of the window as the start of the next one, so that each reminder is due once and the sessions of one series
never push the reminders of another out of a window.
