# On the site

## The safety list

`SiteRegister` reads the ledger of phil/checkin for every participant of the roster, 500 credentials at a time, and
answers in the order of the roster:

| Method | Answer |
|---|---|
| `onSite()` | the participants still inside and those to verify: the list the team calls when the game ends or the weather turns |
| `attended(Role ...$roles)` | the participants who came in at least once, of the roles asked, of every role when none is named |
| `presences()` | every participant, with their entries, whether they are inside or to verify and when they last came in |

Each answer is a list of `Presence`: the participant, the number of entries, whether they are inside, their last entry
and whether they are to verify. A participant who left without being scanned out stays on the safety list: the team goes
and looks rather than guesses. A roster holds 20 000 participants at most, each credential once; a larger one, or one
that lists a credential twice, is refused.

The ledger keeps one attendance per credential: a game gives each participant a credential of its own.

### The game under way

A credential used again from one game to the next brings its attendance along: whoever left the spring game without
being scanned out would still be on the list of the summer game. When your participants keep their credentials, tell the
register the instant the gates of this game open:

```php
$register = new SiteRegister($ledger, $roster, opensAt: $game->gatesOpenAt);
```

- A last entry before that instant belongs to an earlier game: the participant is neither on the safety list nor among
  those who came, and receives no experience.
- If the ledger still has them inside from then and a gate of this game refuses their entry or their exit, they are on
  the list, to verify: they may well be on the site. The register does not count them as come until an entry is
  recorded.
- **Give an instant before the very first arrival**, that of the team who sets up included: whoever came in earlier
  would be missing from the safety list. The clock of an offline gate may be wrong: leave a margin of a few hours.
- The entries of a participant who came in to this game count those of the earlier ones: the ledger does not part them.

Without `opensAt`, every entry counts. A credential for each game remains the surest way.

### A presence to verify

`Presence::$toVerify` is true when the gates cannot say whether a participant is on the site:

- a gate without a network sends its scans later, and their exit arrives after their return: the ledger has them outside
  while they are on the site;
- they are inside, and a gate refused their exit: their badge is revoked, or the checkpoint does not open to it. They
  may have left all the same.

The participant stays on the safety list, which your screen marks as to verify, until a scan settles it. The scans are
never put back in order by their time: the clock of a device may be wrong.

When such a participant comes in, nobody holds them back: the desk of `phil/checkin-bundle` warns the team, who looks at
who came in, then confirms with a button. **Add the targets `toConfirm` and `confirm` to the page of each gate**, as the
guide of the bundle shows, under "A presence to confirm" in its `doc/javascript.md`. Without them, the warning goes with
the result, and the next scan replaces it.

### What the gates must keep to

- **The credential of the site is read at the gates of the site alone.** The ledger keeps one presence per credential,
  whatever the checkpoint: an exit scanned at the door of a workshop takes the participant off the safety list while
  they are on the site. Give the workshops credentials of their own, or scan no exit there.
- **A badge printed again keeps the identifier of its credential**, and only its code changes. Under a new identifier,
  the participant is missing from the list, and their exit is refused.
- **An exit refused leaves the participant on the list**, to verify: the team at the gate notes whether they left.

## The experience award

`AttendanceAwards` gives experience to everyone who came to a game, in one record, from the presence the gates
recorded — never from a list typed after the game.

```php
$award = $awards->award('game:2027-spring', 3, 'member:dee', 'Spring game, three days.');
// players alone; name the roles to reward others: ..., Role::Player, Role::NonPlayer)
```

The `ExperienceAward` holds the game, the points each participant receives (1 to 10 000), who gave them and why (1 to
500 characters on one line), when, in UTC, and the participants who receive them, each once. An award to no one is
refused with `AwardRefused`. The library records nothing itself: the application writes the award where it keeps
experience — tilttek/progression, a character sheet — once per game, under the game's identifier.
