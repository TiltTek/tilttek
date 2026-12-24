# During play

## The signals

Anyone at the table raises a signal at any moment, without explaining why:

| Signal | Tool | Meaning |
|---|---|---|
| `SignalKind::XCard` | X-card | take out what has happened |
| `SignalKind::Pause` | Script Change | stop the scene for a moment |
| `SignalKind::Rewind` | Script Change | go back and play the moment differently |
| `SignalKind::FastForward` | Script Change | skip past the scene |
| `SignalKind::OpenDoor` | open door | leave the game |
| `SignalKind::CheckIn` | check-in | the game master asks how everyone is doing |
| `SignalKind::AllGood`, `Unsure`, `NotOkay` | check-in | the answers: go on, slow down, stop |

```php
$signal = $safety->raise($table, $participant, SignalKind::XCard, $isGameMaster, $now);
```

A signal of a tool the table does not use raises `ToolNotEnabled`; a check-in asked by someone else than the game
master raises `NotGameMaster`.

## Anonymous by default

A signal says who raised it only at a table that chose named signals, and never an answer to a check-in nor the check-in
itself. An anonymous signal has no author: the store keeps none, the observer pushes none. Its identifier is drawn at
random, so that it tells nothing of who raised it or when.

A table may choose named signals while a participant's page still says that theirs is anonymous. `raise()` therefore
takes, last, whom the participant was told their name would be shown to, `namedTo`: null for nobody. A name that would
go further than announced is left out, and the signal is raised all the same.

## Who sees a signal

| Signal | Seen by |
|---|---|
| the open door, the answers to a check-in | the game master alone |
| the check-in | the whole table |
| the X-card and Script Change | the whole table, or the game master alone when the table chose the discreet signal |

`TableSafety::signals()` gives the game master every signal of the table, and the others those the whole table sees,
the last 100 or those after a moment, in the order they were raised. The participants' list is drawn from the signals
the whole table sees alone: a discreet signal never pushes one of theirs out of it, nor tells them by its absence that
one was raised.

## Seen by the game master

The game master marks a signal as seen with `TableSafety::acknowledge()`; it answers false for a signal the table does
not have, or one already seen.

Every signal but the check-in and the answer that all is good is an alert — `SignalKind::isAlert()`,
`SignalKind::alerts()` — and waits for the game master to see it, however many signals follow it:

```php
$safety->countUnacknowledged($table);  // 2
$page = $safety->unacknowledged($table);        // the first page, oldest first
$page->signals;                                 // its alerts
$safety->unacknowledged($table, $page->next);   // the next page; $page->next is null on the last one
```

A page holds `TableSafety::UNACKNOWLEDGED_PAGE`, 50, alerts, and the next one starts after its last alert: alerts
seen meanwhile in another window never make it skip any. An X-card raised before a hundred other signals is out of
the list of `TableSafety::signals()`, but still at the head of the alerts not seen yet.

## The observer

A `SignalObserver` given to `TableSafety` is told of each signal once it is kept, and of each signal marked as seen, to
push it to the screens of the table. `Signal::toArray()` is what it pushes: identifiers, the kind, the audience and the
moments — the author's reference only on a named signal.

## Check-ins

An answer names the check-in it answers: its form sends the identifier of the check-in it showed, which
`TableSafety::raise()` takes last, and the answer is refused with `StaleCheckIn` unless that check-in is still the
table's last one. An answer from a screen left open while the game master asked again never counts for the new
check-in.

```php
$asked = $safety->lastCheckIn($table); // the last check-in, without its answers; null if none
$safety->raise($table, $participant, SignalKind::Unsure, false, $now, $asked->id);
```

`TableSafety::checkIn()` counts the answers to the last check-in, without saying who gave which:

```php
$tally = $safety->checkIn($table);

$tally->askedAt;           // when the game master asked, or null
$tally->allGood;           // 3
$tally->needsAttention();  // true when someone is unsure or not okay
```

An answer counts once per signal, for the check-in it names alone; a check-in asked again starts the count over. The
store counts the answers to the last check-in, `SignalStore::countAnswers()`, without reading them: however many answers
a check-in received, showing a screen costs the same. Only the list of `TableSafety::signals()` stops at the last
`TableSafety::SIGNALS_LIMIT`, 100, for a screen. How many answers a participant gives to one check-in is the
application's to bound, since an anonymous answer does not say who gave it: `tilttek/table-safety-bundle` allows two by
default.
