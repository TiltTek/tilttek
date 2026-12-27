# Privacy

## What is kept of a member

| Where | What |
|---|---|
| A night they host | Their identifier. |
| A table they lead | Their identifier. |
| A sign-up | Their identifier, whether they bring a guest, whether they wait, their table and their vote. |

A guest has no name, and no other trace than the place they take. The names of the members are not kept: the application
gives them. The bundle writes no log, but for a listener that fails: the event, the night and the error.

## Who reads what

The [screens](screens.md) say who reads the names of those who come. No page shows who voted for which game; the
database holds it, so that a member may change their vote. The suggestions name who can bring a game: a `ShelfReader`
gives only the shelves the members show to the others.

## Export and erasure

With `phil/privacy-bundle` installed, the module `tilttek_game_night` answers the requests of a member whose data
subject is the identifier `NightAccess::member()` gives. Without it, call `NightForgetter::forget()` when an account
closes.

| Part | Export | Erasure |
|---|---|---|
| Nights they host | The date, the venue and the status. | The night stays, under the host `forgotten-host`, shown as "A member". Those who manage every night run it. |
| Tables they lead | The table and its game. | The table stays, without a leader. |
| Sign-ups and votes | The guest, the status, the table and the vote. | Deleted. |

The export names nobody else. The sign-up of a published night still to come goes as if the member withdrew: the members
waiting get the places, and the events say so. That of a past or a cancelled night goes in silence. An erasure run twice
gives the same report.

## How long

The bundle deletes nothing by itself. An application that sets a limit reads the old nights with `NightQuery::all()`,
the latest first, and removes them through `NightCatalog::delete()`.
