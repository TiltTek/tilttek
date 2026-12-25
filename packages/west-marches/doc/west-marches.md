# Open campaigns

## The group of game masters

An open campaign has no single game master who owns the world: it belongs to the group. `addGameMaster()` adds a
member to the group, or brings back one who stepped back; `retireGameMaster()` lets one step back. The group keeps at
least one active game master, and a game master hands over every outing they hold before stepping back. A game master
who stepped back stays on record, since the reports name them.

`load()` tells, for each game master in the order they joined, how many outings they hold scheduled and how many they
have run. Given `maxScheduledPerGameMaster`, the service refuses an outing to a game master who already holds that
many, so that the load spreads over the group.

`rewards()` tells, in the same order, what each game master has given in their reports: the gold won and the levels
gained. The gold the characters spent or lost is left out. Compare `goldPerCharacter()` and `levelsPerCharacter()`,
since the totals grow with the outings run. The figures come from outcomes the players read in the reports: the
application decides whether to show them to everyone or to the game masters only.

## The board

A player proposes an `Outing`: its title, its goal, the fewest and the most players of its party, 1 to 12. It goes on
the board proposed, without a game master nor a party.

| Action | Allowed when | Becomes |
|---|---|---|
| `take()` | The outing is proposed, the member is an active game master who neither plays in its party nor waits for a seat and holds fewer outings than the limit, if any, and the date is at or after the proposal. | Scheduled, with its game master and its date. |
| `handOver()` | The outing is scheduled, and the same holds for the new game master. | Scheduled, with the new game master, on the same date or a new one. |
| `reschedule()` | The outing is scheduled, and the date is at or after the proposal. | Scheduled on the new date. |
| `cancel()` | The outing is open; its proposer while no game master has taken it, else an active game master. | Cancelled. |
| `report()` | The outing is scheduled, and the report is by its game master. | Played. |

`board()` gives the open outings: the scheduled ones by date, then the proposed ones, oldest first. `Outing::isReady()`
tells whether the party has its fewest players, `Outing::isFull()` whether it has its most.

An outing may advise levels: `minLevel`, `maxLevel`, both or neither, from 1 to 30. It is advice: a character of another
level signs up all the same. `Outing::suits()` tells whether a level is within it, for the board to warn the player.

```php
$marches->propose(new Outing('crypt', 'marches-1', 'member-ben', 'Open the crypt', $now, maxPlayers: 4, minLevel: 3, maxLevel: 6));

$advised = $marches->outing('crypt')->suits($marches->character('brienne')->level);
```

## Changing tables

`signUp()` adds a character to the party of an open outing; `withdraw()` takes it out. A character signs up when it is
active and on no other open outing, its player has no other character in the party, and its player does not run the
outing. Each `Signup` keeps the player of the character at that time. Before the report, withdraw the characters whose
player did not come: the report gives an outcome to every character of the party. An outing whose party is empty has no
report: cancel it.

## The waiting list

Once the party is full, `joinWaitingList()` puts a character on the waiting list of the outing, 50 at most, one per
player; `leaveWaitingList()` takes it off. Waiting holds nobody back: the character may wait for several outings, and
sign up for another meanwhile.

When a seat frees, nobody gets it by speed: `signUp()` is refused while others wait. The game master reads
`waitingList()` and gives the seat with `admit()` to whomever they choose. While the outing is only proposed, any active
game master may do it.

```php
// The party of "barrow" is full, "brienne" in it, and "member-ana" runs it.
$marches->joinWaitingList('barrow', 'odo', $now);
$marches->withdraw('barrow', 'brienne');

foreach ($marches->waitingList('barrow') as $waiting) {
    // $waiting->character, $waiting->since, $waiting->lastPlayedAt, $waiting->available
}

$marches->admit('barrow', 'odo', 'member-ana', $now);
```

`lastPlayedAt` is the last outing the player played in, with any character, so that a new character does not make them
look like someone who has never played; it is null when they have played none. The list keeps the order of arrival.
`available` is false for a character out on another open outing, or dead since: `admit()` refuses it. Such a character
still counts as waiting: take it off the list so that `signUp()` opens again once nobody waits.

The list is emptied when the outing is played or cancelled. To tell those who waited, read `Outing::$waiting` before.

## The report

Nothing counts until the game master who ran the outing writes its `OutingReport`: a summary, one `CharacterOutcome`
per character of the party — gold won or spent, levels gained, death —, the regions found, and notes for the game
masters only. The service checks that the outcomes match the party exactly, that the regions exist in the campaign, and
that no character's gold falls below 0 nor its level passes 30; then the store keeps the report, the outing played and
the characters back from it at once.

`reportOf()` and `reports()` give the reports, in the order the outings were played; the players read them without
their notes. `outingsOf()` gives the outings a character has played, each with the player who played it then.

## The roster

The roster holds each character as it stands after its last outing. `addCharacter()` adds a new, active character;
`retireCharacter()` retires it for good; `transferCharacter()`, by a game master, hands it to another player when its
player leaves. A character on an open outing withdraws first, and one on a waiting list leaves it. Neither changes the
parties of past outings.

## The shared map

The game masters prepare each `Region` with a description and a secret. `map()` gives, to the game masters, every region
with its secret and the outing that found it first, if any; to the players, only the regions found, without their
secret.

## Correcting a text

Any active game master of the group corrects a typo, or takes out the name of a real person, whatever the status of the
record. A text left null stays as it is; an empty one clears a goal, a description, a secret or notes.

| Action | Corrects | Never changes |
|---|---|---|
| `correctCharacter()` | The name. | The player, the level, the gold, the status. |
| `correctRegion()` | The name, the description, the secret. | Which outing found it. |
| `correctOuting()` | The title, the goal. | Its date, its game master, its party, its waiting list, its levels advised. |
| `correctReport()` | The summary, the notes. | The gold, the levels, the deaths and the regions found, already counted. |

Pass the revision the game master read, kept in the form: when someone else has saved the record since, the correction
is refused with a `MarchesConflict`, and erases nothing. A signup moves the revision of an outing too.

```php
$read = $marches->region('old-hills');
$marches->correctRegion('old-hills', 'member-ana', $read->revision, description: 'Barrows, heather and standing stones.');
```

## Writing over a stale read

Each `Character`, `Outing`, `Region` and `OutingReport` carries its revision. `Contract\WestMarchesStoreInterface` saves
one only over the revision it was read at, so that two writers never both take the last seat of a party; the second gets
a `MarchesConflict` and reads again. A signup moves the revision of the character too: two outings never both take it,
and it never joins one while it retires or changes hands.

The group of game masters and the limits of a campaign carry no revision: they are read, then written. Two game
masters who step back at the same instant may leave the group empty, one who steps back while taking an outing keeps
it, and two outings taken at once may pass the limit by one. `addGameMaster()` and `handOver()` repair the first two;
an application that wants none of them runs these actions one at a time per campaign.

## Who may ask

The service checks the game master named in `take()`, `handOver()`, `transferCharacter()`, `cancel()`, `admit()`,
`report()`, `correctCharacter()`, `correctRegion()`, `correctOuting()` and `correctReport()`. It does not know who is
signed in: the application passes that member, never one read from the request, and decides who may call
`addGameMaster()`, `retireGameMaster()`, `addRegion()`, `handOver()`, `reschedule()`, `signUp()`, `withdraw()`,
`joinWaitingList()`, `leaveWaitingList()` and `retireCharacter()`. `waitingList()` tells when each player last played:
keep it for the game masters. `addCharacter()` keeps the level and the gold it is given, and `propose()` the member who
may cancel the outing: the application decides both, never the request alone. `region()` gives the secret of a region:
keep it for the game masters, and show the players `map()`.

## A member's data

For an export, filter by the member what `gameMasters()`, `roster()` and `reports()` give, and the `outings()` of the
store: who proposed each, who runs it, the players of its party and those waiting for a seat. `board()` and
`outingsOf()` are not enough: neither gives a cancelled outing, and the roster no longer names the member on a character
handed to another player.

The library erases nothing: the parties and the reports are the history of the group, and name members by their
identifier. Give it an identifier that says nothing of the person, never a name, so that closing an account outside the
library leaves no name here. The names of characters, the titles, the goals and the reports are free text: the
application asks its members to name no real person there, and a game master takes such a name out with the
[corrections](#correcting-a-text).
