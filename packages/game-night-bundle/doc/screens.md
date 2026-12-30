# Screens

Under the prefix of the routes. Every answer is private and never kept in a cache. A visitor is sent to the login of the
firewall.

| Page | Who | What it does |
|---|---|---|
| `/upcoming` | Members | The published nights that have not ended, the next one first, 20 a page. |
| `/mine` | Members | The nights the member signed up for, the latest first. |
| `/night/{night}` | Members | A night: their place, the tables and the vote. |
| `/night/{night}/suggestions` | Who holds a place, who runs the night | The games that suit a table or a number of players. |
| `/hosted` | Members | The nights the member hosts, or every night for one who manages them. |
| `/plan` | Who plans nights | A new draft. |
| `/night/{night}/again` | Who runs the night and plans nights | Another draft like it. |
| `/night/{night}/manage` | Who runs the night | Its publication, its tables, its vote, its sign-ups and its cancellation. |
| `/night/{night}/tables/add`, `/night/{night}/table/{table}` | Who runs the night | A table: its game, its seats and who leads it. |
| `/night/{night}/games` | Who runs the night | A search of the catalogue, for the vote, a table or a game played. |
| `/night/{night}/played/{game}` | Who runs the night | A game played, sent to the play log. |

## Who runs a night

Its host, and every member for whom `NightAccess::manages()` says yes. Only a manager chooses another host. A draft
exists for those who run it only: for anybody else, it is not found, as if it did not exist.

The menu shows "Nights I run" to who plans nights and to every member who hosts one, even without the right to plan:
a manager may have given them the night.

## Who reads the names

The names of the members signed up, where they sit and which games they can bring are for those who hold a place at the
night and for those who run it. A member who waits, or who has not signed up, reads the places taken only. The name of
the host and of who leads a table are for every member. `MemberDirectory::names()` knows who looks, and may leave out a
member they blocked, who then reads as "A member". The vote shows what each game received, to everybody the same.

## Signing up

A sign-up takes one place, or two with a guest. It holds them when they are free and nobody waits; otherwise it waits,
in the order members signed up. The first in line is served first: a member who waits for two places keeps those behind
them waiting. To add or remove a guest, a member withdraws and signs up again, at the end of the line.

Sign-ups, seats and votes close when the night starts.

## Another night like one

The form opens a week after the night, or as many weeks as it takes to be in the future, at the same time of the day.
The new night gets the tables, their seats and their games. It does not get the leaders, who have not been asked, nor
the vote, nor a game the catalogue no longer offers.

## The suggestions

For a table, they count the members seated there and their games, or its seats while it is empty. For everybody, they
count four players until the form says another number, and the games of all those who hold a place. The time is that of
the whole night. A game the catalogue does not know the number of players of is not suggested.

Those who run the night may tick "The end cannot move", for a room that closes at a set time. The time is then what is
left before the end, less the minutes they keep to set up and tidy up, and the page shows two lists: the games that end
in time, by their longest playing time, and those whose length the catalogue does not know. Before the night starts, the
time left is the whole night. The choice stays in the address (`fixed=1&reserved=15`) and is not kept with the night;
for a member who does not run it, the address changes nothing.

## The games played

Once a published night has started, and when the application names a `play_journal`, a game found by the search opens a
form: the table, the players among those who hold a place, their guests and the length. The bundle keeps nothing of it.
The same form sent twice sends the same play, under one identifier: the play log keeps the first and leaves the second.
The page opened again logs another game. A play logged by mistake is corrected or removed in the play log.

## What a page answers

A form refused is shown again with its reason and the status 422. A button refused goes back to its page, which says
why. A button whose CSRF token is missing or old gets the status 403. A form that plans a night, adds a
table or logs a game keeps a key drawn with the page: sent twice, it does it once.

A button pressed while somebody else changes the night is tried again after a short pause, ten times at most, before the
page says that the night has changed. A form that changes a table is refused with the same words when somebody else
changed that table since the page was opened, so that two hosts never undo each other's work; a sign-up meanwhile does
not count. A page that finds the night changing under each of five readings answers 503, to
be asked again a second later.
