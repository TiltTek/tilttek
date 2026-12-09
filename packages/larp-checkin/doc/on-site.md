# On the site

## The safety list

`SiteRegister` reads the ledger of phil/checkin for every participant of the roster, 500 credentials at a time, and
answers in the order of the roster:

| Method | Answer |
|---|---|
| `onSite()` | the participants still inside: the list the team calls when the game ends or the weather turns |
| `attended(Role ...$roles)` | the participants who came in at least once, of the roles asked, of every role when none is named |
| `presences()` | every participant, with their entries, whether they are inside and when they last came in |

Each answer is a list of `Presence`: the participant, the number of entries, whether they are inside and their last
entry. A participant who left without being scanned out stays on the safety list: the team goes and looks rather than
guesses. A roster holds 20 000 participants at most, each credential once; a larger one, or one that lists a
credential twice, is refused.

The ledger keeps one attendance per credential: a game gives each participant a credential of its own.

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
