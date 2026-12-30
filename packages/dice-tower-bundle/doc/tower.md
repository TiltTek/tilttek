# The tower in PHP

`DiceTower` is a public service. A table, a roller and a member are `Phil\Resource\ResourceReference`s the application
gives: `table:7`, `member:42`.

## Rolling and dropping

```php
use Phil\Resource\ResourceReference;
use Tilttek\DiceTowerBundle\Application\DiceTower;

$entry = $tower->roll(ResourceReference::of('table', '7'), '4d6kh3', ResourceReference::of('member', '42'), locale: 'fr');
```

`roll()` reads the expression in the notation of the locale, rolls it in the journal of `TilttekDiceBundle` — owned by
the roller, with the rounding asked for — and drops it in the table's tower. `drop()` drops a roll the journal already
holds, by its identifier, and raises `UnknownRoll` for one it does not hold:

```php
$recorded = $diceRolls->rollReplayable('1d20+5', $member);
$entry = $tower->drop($table, $recorded->id(), $member);
```

A dropped roll is kept in the log with a position after every earlier drop, pushed to the table's topic, and handed to
the relays. A hub or a relay that fails is logged; the roll stays in the log.

## Reading the entries

```php
$tower->entries($table);       // the last entries, the earliest first
$tower->entries($table, 41);   // the entries after the position 41
$tower->entry($table, 42);     // one entry, or null

$page = $tower->after($table, 41);
$page->entries;                // the entries after the position 41
$page->more;                   // whether others follow them
```

Each list holds as many entries as the `history` at most. A roll erased from the journal since it was dropped is left
out and takes no place in the list. A viewer who missed more than one page asks for the next one after the last entry
it read, as long as `more` is true. Each table counts its own positions, from 1, so that they say nothing of the other
tables: a viewer remembers the last position it saw and asks for those after it. A position is never given twice, even
after its drop is erased.

## When a viewer loses access

The subscription a viewer was given stays valid on the hub after the application stops allowing them: renew the
table's topic as soon as it does — a player who leaves the table, a member removed —:

```php
$tower->renew($table);
```

The bundle calls it for you when the application dispatches an event once the access is gone: implement
[`TableDepartures`](extension-points.md#when-a-viewer-loses-access). An access that expires on its own dispatches
nothing: call `renew()` when it ends.

The tower then publishes to the next generation of the topic, which only a viewer `TableAccess` still allows is
subscribed to: the connections and the authorizations given before receive nothing more. The former topic is told
once, `{"renewed": true}`, with no entry; the overlay's controller then reads the address of the new topic from the
route of the missed entries, which refuses a viewer who lost access. A page that did not receive this notice, its
connection being down, finds the new address when it comes back.

## The payload

`TowerEntry::toArray()` is what a subscriber receives, as JSON:

```json
{
    "position": 42,
    "table": "table:7",
    "roll": "0d0000000e0000000f00000010000000",
    "roller": "member:42",
    "rolled_at": "2026-11-12T20:00:00+00:00",
    "dropped_at": "2026-11-12T20:00:00+00:00",
    "results": [
        {
            "expression": "2d{coin}",
            "total": 1,
            "output": 1,
            "sets": [
                {"notation": "2d{coin}", "die": "coin", "dice": [
                    {"value": 1, "face": "heads", "kept": true},
                    {"value": 0, "face": "tails", "kept": true}
                ], "group": null, "place": null, "totals": false}
            ],
            "partial": false
        }
    ]
}
```

It carries identifiers and the result only. The roller is the opaque reference the application gave: the page turns
it into a name for the viewers allowed to see it, never the hub. `rolled_at` is when the dice were rolled, `dropped_at`
when the roll fell in this tower: a page that shows what is new compares `dropped_at`.

At most 500 dice are listed; `partial` is true when some are left out. The total is always that of the whole roll. The
summary skips what does not have the journal's shape.

In a group, `{4d6, 3d8}kh1`, the totals of the expressions are a set of their own, whose `totals` is true, in the order
of the expressions. Each set rolled for one of them gives the rank of that set in `sets`, `group`, and which total it
made, `place`, from 0. The dice of a total that is not kept did not count, although they are `kept` in their own set.

## Privacy

When a person is erased, erase their rolls from the journal and their drops from the towers:

```php
$diceRolls->eraseOwner($member);
$tower->eraseRoller($member);
```

An entry whose roll was erased from the journal is no longer given, even before its drop is erased. A page already open
keeps the entries it shows until it is loaded again: nothing tells it of the erasure. An application that must take
them away at once has its open pages loaded again.

## Long-running processes

Nothing is kept between two requests: the order of a tower and the entries a viewer missed come from the log, read
from its store each time. The memory store, for tests, is emptied between two requests of a worker by the
`kernel.reset` tag.
