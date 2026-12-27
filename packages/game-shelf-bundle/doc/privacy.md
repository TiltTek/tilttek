# Privacy

## What is kept of a member, and who reads it

| What | Who reads it |
|---|---|
| Their copies: the game, the statuses, the edition | The member, and those they show the shelf to. |
| Where a copy is kept, whether it may leave the house | The member alone. |
| Their wishes: the game, the kinds, the level | The member, and those they show the wishlist to. |
| Their notes: the rating, the comment, the tags, the plays | The member alone. |
| The games they can bring to a night | Those the game nights show them to, once the member agreed. |

Everything is private to start with. The shelf, the wishlist and the game nights are three separate choices, made on the
page `/sharing`. The names of the members are not kept: the application gives them. The bundle writes no log, but for a
listener that fails: the event, the identifier of the member and the error.

A member who shows their shelf to anyone shows the games they have at home. The page names them as `MemberDirectory`
does: give a pseudonym, never a full name nor an address.

The game nights ask for the games of a list of members, without a reader: the application only gives the members of a
night whom everyone there may see, and leaves out an account it blocked.

The report of the last import stays in the session of the member: counts, rows and identifiers of games, never the file.

## Export and erasure

With `phil/privacy-bundle` installed, the module `tilttek_game_shelf` answers the requests of a member whose data
subject is the identifier `ShelfAccess::member()` gives. The export holds everything above, with the three choices. The
erasure removes the four kinds of rows.

Without it, call `ShelfForgetter::forget()` when an account closes.

An erasure tells the application what left the shelf, by the same events as when a member takes it off: a trade service
drops the copies offered, and a stock reminder the wishes. An erasure run twice gives the same report, and tells nothing
the second time.

## How long

A shelf is kept until its member empties it or their account closes: the bundle deletes nothing by itself.
