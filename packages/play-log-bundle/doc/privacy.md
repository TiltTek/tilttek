# Privacy

## What is kept of a member

| Where | What |
|---|---|
| A play they logged | Their identifier, the game, the date, the length, the group and the place. |
| A seat | Their identifier, their score, whether they won, whether they confirmed. |
| A refusal | Their identifier, so that nobody names them in that play again. |

A guest has no name: only a score and a win. The place is a line the member types: the form asks for "at the club"
rather than an address. The bundle writes no log, but for a listener that fails: the event, the play and the error.

## Who names whom

A member is named by those who know them: `PlayerDirectory::companions()` decides who may seat whom, and leaves out who
does not want to be found. The seat waits for their answer, unless `PlayerConsent` says they agreed beforehand. A seat
they declined becomes a guest's: the score and the win stay, since they belong to the play.

A member agrees to a play and to the group that reads it. When who logged it gives it to another group, their seat waits
again, and that group reads a guest until they answer. An agreement given beforehand through `PlayerConsent` holds for
the group it was given for. The member is told that a group they are not in reads the play, never which one.

The statistics of a member show, in their list of partners, the members whose seats are confirmed only.

A closed account and a blocked member are named nowhere, once `PlayerDirectory::names()` leaves them out: "A member"
takes their place in a play and in the files, and the statistics skip them. The play itself stays: blocking a member
hides their name, not what was played.

## Export and erasure

With `phil/privacy-bundle` installed, the module `tilttek_play_log` answers the requests of a member whose data subject
is the identifier `PlayerAccess::member()` gives.

| Part | Export | Erasure |
|---|---|---|
| Plays they logged | The game, the date, the length, the result, the group and whether they are in it, the place, the number of players and their own seat. | Deleted, for everybody who took part. |
| Seats others gave them | The same, with whether they confirmed; a group they are not in is not named. | Made a guest's: the score and the win stay. |
| Refusals | The play, marked as declined. | Deleted. |

The export counts the other players and names none, since who they are is about them. An erasure run twice gives the
same report. Each play deleted or changed raises its events: an application that copied something from them erases its
copy.

An export made while the plays of the member are written may miss one, as the files of the pages may: see
[An export while plays are written](screens.md#an-export-while-plays-are-written).

## How long

The bundle deletes nothing by itself: a play is a memory its members keep. An application that sets a limit deletes the
plays through `PlayLog::delete()`.
