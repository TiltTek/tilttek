# Entry rules

## The participants

A `Participant` is who holds a credential of the game, as the entry rules read them: the credential of phil/checkin
they enter with, the participant as tilttek/larp-rules-quiz knows them, the `Role` they come as (`Player`,
`NonPlayer`, `Staff`), the faction of their character or none, whether they are of age and whether their waiver is
signed. The library keeps no name, no birth date and no medical note.

```php
use Tilttek\LarpCheckin\Participant;
use Tilttek\LarpCheckin\Role;

Participant::of('ticket-ana', 'member:ana', Role::Player, 'Wolves', adult: true, waiver: true);
```

- Identifiers are 1 to 128 printable ASCII characters without spaces, as phil/checkin keeps a credential's.
- A faction is 1 to 40 letters, digits, spaces, dots, apostrophes, hyphens or underscores, beginning and ending with a
  letter or a digit: it holds neither a quote nor a backslash, so that it is written into a rule as it is.

The application lists the participants of a game in a `Contract\Roster`: one credential per participant, one
participant per credential. `Store\InMemoryRoster` holds them in memory and refuses a credential or a participant
twice.

## What the rules read

`LarpAttributes` answers, for each credential, what the rules read; `CheckinBundle\LarpCredentialAttributes`, the
`CredentialAttributes` of phil/checkin-bundle, gives it to the bundle under `attributes['larp']`:

| Key | Value |
|---|---|
| `known` | whether the credential is one of the roster's |
| `participant` | the participant's identifier, or null |
| `role` | `player`, `npc` or `staff`, or null |
| `faction` | the faction, or null |
| `adult` | whether the participant is of age |
| `waiver` | whether their waiver is signed |
| `rules_quiz` | whether they passed the rules quiz on the current version of the rules |

A credential of no one in the game has every key, `known` false and the others false or null: a rule reads them
without a warning, and refuses. A new version of the rules asks for the quiz again: the clearance of
tilttek/larp-rules-quiz says so, and `rules_quiz` follows it.

## The rules of a checkpoint

`EntryRules` says what a participant needs to pass one checkpoint. Every rule asks for a credential of the game; each
`with…()` adds a requirement and gives new rules.

```php
use Tilttek\LarpCheckin\EntryRules;
use Tilttek\LarpCheckin\Role;

$camp = EntryRules::open()
    ->withRulesQuiz()
    ->withWaiver()
    ->withAdult()
    ->withRoles(Role::Player, Role::Staff)
    ->withFactions('Wolves', 'Ravens');

$camp->expression();
// attributes['larp']['known'] === true and attributes['larp']['rules_quiz'] === true and ...
```

- `withRoles()` names at least one role, each once.
- `withFactions()` names 1 to 20 factions, each once; a participant without a faction is kept out.
- The expression is written in 1 000 bytes at most, the longest rule the bundle evaluates: rules whose factions do not
  fit are refused when they are built.

`EntryRulebook` guards the checkpoints of a game, up to 100, each by its rules; `CheckinBundle\RulebookAdmissionRules`
is the bundle's `AdmissionRules`. `ruleFor()` gives the expression of a checkpoint, or null for one it does not guard,
which then admits on the admission policy alone. `with()` replaces the rules of a checkpoint already guarded;
`without()` removes them.

## Why someone is kept out

The bundle answers `wrong_checkpoint` when a rule refuses. `EntryDesk` tells the volunteer why:

```php
use Phil\Checkin\CheckpointId;
use Tilttek\LarpCheckin\EntryDesk;

foreach (new EntryDesk($rulebook, $attributes)->refusals('ticket-ben', CheckpointId::of('wolves-camp')) as $refusal) {
    echo $refusal->explain(), "\n";
}
// The rules quiz is not passed on the current rules.
// This checkpoint does not admit this faction.
```

The refusals come in the order the rule reads its requirements: `UnknownParticipant` alone for a credential of no one
in the game, then `RulesQuiz`, `Waiver`, `Adult`, `Role` and `Faction`. They come from the same fields as the
expression and always agree with it: the tests and the fuzz target evaluate both on every kind of participant.
`EntryRefusal::explain()` gives an English sentence; an application translates the case's value.
