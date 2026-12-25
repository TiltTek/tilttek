# Privacy

## What is kept of a member

| Where | What |
|---|---|
| A series they run or play in | Their identifier. |
| A session they run in place of another | Their identifier. |
| A reply | Their identifier, and whether they come, are absent, or were absent late. |
| A reminder handed over | Their identifier and the start of the session, until it starts. |
| A calendar address | Their identifier, the digest of its secret and when it was drawn. |

No reason is asked for an absence, and none is kept. The names of the members are not kept: the application gives them.
The bundle logs only a listener or a reminder that fails: the event, the series or the session, and the error.

## Who reads what

The game master, the players and the substitute of a session read who comes to it. Only the member and the game masters
read that an absence came late. Nobody outside the table reads that a session exists. Whoever holds a [calendar
address](calendar.md) reads the dates and the campaigns of its member.

## Export and erasure

With `phil/privacy-bundle` installed, the module `tilttek_session_scheduler` answers the requests of a member whose data
subject is the identifier `SessionAccess::member()` gives. Without it, call `MemberForgetter::forget()` when an account
closes.

| Part | Export | Erasure |
|---|---|---|
| Series they play in | The campaign, the first session, the time zone and the rule. | They leave it. The quorum goes down with the number of players when it has to. |
| Series they run | The same, marked as run by them. | The series stays, under the game master `forgotten-game-master`, shown as "A member". Its sessions to come are cancelled. |
| Sessions they ran for another | The start and the status. | The session goes back to the game master of the series. |
| Replies | The session, its start and the reply. | Deleted, those of past sessions too. |
| Calendar address | When it was drawn. | Deleted. |
| Reminders handed over | Left out: they say no more than the sessions. | Deleted. |

The export names nobody else. The events of the library tell the players of what changes for them. To keep the sessions
of a game master who leaves, hand their series over first, on its page or with `SessionScheduler::changeSeries()`. An
erasure run twice gives the same report.

## How long

The bundle deletes no past session by itself. An application that sets a limit deletes the rows of
`tilttek_session_scheduler_session` that started before it, whose replies go with them.
