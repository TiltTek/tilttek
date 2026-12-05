# Reveals

## Audiences and viewers

An entry is read by its audience:

| Audience | Read by |
|---|---|
| `Audience::everyone()` | Every player. |
| `Audience::team()` | The organising team only. |
| `Audience::keys('faction:north', 'character:42')` | The players who hold one of 1 to 50 keys. |

A key is 1 to 64 ASCII letters, digits, `.`, `_`, `-` or `:`, from a letter or a digit; the application chooses what
it names. `Viewer::team()` reads every entry at any time; `Viewer::player(...$keys)` holds up to 200 keys.

## Reveal times

A reveal time is a moment of the real world, never a date of the world of the game. The organisers set it as a wall
time of the event, in its time zone:

```php
RevealTime::at('2027-07-17 21:00', 'America/Toronto');          // in the zone of the event
RevealTime::of($instant, 'America/Toronto');                    // a moment, kept to the second
RevealTime::fromString('2027-07-18T01:00:00Z', 'America/Toronto');
```

The zone is a region of the time zone database or `UTC`; an abbreviation (`EST`) or an offset (`+02:00`) is refused,
since it does not follow the clock changes. A wall time the clocks skip when they go forward is refused: nothing is
published an hour early or late. A wall time seen twice when they go back is the first one. `toString()` writes the
moment in UTC; `local()` gives it as the clocks of the event show it.

An entry is revealed from its second on: `isDueAt($now)` is true from that second. An entry without a reveal time is
revealed as soon as it is in the timeline.

## The reader

`TimelineReader` reads the timeline by a PSR-20 clock:

| Method | Gives |
|---|---|
| `seenBy($timeline, $viewer)` | The entries the viewer reads now. |
| `nextReveal($timeline, $viewer = null)` | The earliest reveal still to come, for that viewer or for anyone; null when none is left. |
| `revealedSince($timeline, $viewer, $since)` | The entries revealed to the viewer after that moment and up to now. |

A scheduled task runs at `nextReveal()`, tells the players what `revealedSince()` gives, and plans the next run; a run
that comes late reveals nothing early, and the next one catches up.
