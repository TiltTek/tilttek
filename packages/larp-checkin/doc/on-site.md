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

### A presence to verify

A gate without a network sends its scans later. When the exit of a participant arrives after their return, the ledger
has them outside while they are on the site. From 0.3.2 on, `phil/checkin` says so, and `Presence::$toVerify` is true: the
participant stays on the safety list, marked by the screen as to verify, until their next scan made online. The scans are
never put back in order by their time: the clock of a device may be wrong. Earlier versions of `phil/checkin` say nothing
of the doubt, and the participant is missing from the list: update it before a game that scans offline.

### What the gates must keep to

- **The credential of the site is read at the gates of the site alone.** The ledger keeps one presence per credential,
  whatever the checkpoint: an exit scanned at the door of a workshop takes the participant off the safety list while they
  are on the site. Give the workshops credentials of their own, or scan no exit there.
- **A badge printed again keeps the identifier of its credential**, and only its code changes. Under a new identifier,
  the participant is missing from the list, and their exit is refused.
- **An exit refused leaves the participant on the list.** `phil/checkin` refuses the exit of a revoked credential, or one
  at a checkpoint the credential does not open: the team at the gate notes that they left.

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
