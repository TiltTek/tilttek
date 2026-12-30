# tilttek/larp-checkin

**Let LARP players in at the gates of phil/checkin-bundle: entry rules such as the waiver and the rules quiz, who is
still on site, and experience for all who came.**

tilttek/larp-checkin is a plain PHP library that brings a LARP to the gates of phil/checkin-bundle. The team writes the
entry rules of each checkpoint as values — the rules quiz passed on the current rules, the waiver signed, being of age,
some roles, some factions — and the bundle evaluates them at the gate, online or offline, on what the library tells it
of each participant. The volunteer who sees a refusal learns which rule keeps the player out. From the ledger of the
gates, the library lists who is still on the site, for safety, and gives experience to everyone who came, in one
record.

- **Entry rules as values**: `EntryRules` and `EntryRulebook`, written as the ExpressionLanguage rules of
  phil/checkin-bundle, never typed as expressions by the team.
- **What the rules read**: `LarpAttributes`, given to the bundle by `CheckinBundle\LarpCredentialAttributes`: the
  participant, role, faction, age, waiver and the clearance of tilttek/larp-rules-quiz.
- **Why someone is kept out**: `EntryDesk`, the refusals of a checkpoint, always in agreement with the bundle.
- **Who is on the site**: `SiteRegister`, the safety list and the attendance, read from the ledger of phil/checkin by
  batches.
- **Experience for everyone who came**: `AttendanceAwards` and `ExperienceAward`, one record per game, from the
  presence the gates recorded.
- **Checked stored forms**: versioned, every key checked, the place of each refusal named; fuzzed.
- **Worker-safe**: immutable values, stateless services.

## Status

| Part | State |
|---|---|
| `Participant`, `Role`, `Contract\Roster`, `Store\InMemoryRoster`: who holds a credential | Implemented and tested |
| `LarpAttributes`: what the bundle's rules read, with the rules quiz | Implemented and tested |
| `CheckinBundle\LarpCredentialAttributes`, `CheckinBundle\RulebookAdmissionRules`: the ports of phil/checkin-bundle | Implemented and tested |
| `EntryRules`, `EntryRulebook`, `EntryDesk`, `EntryRefusal`: entry rules and their refusals | Implemented and tested, fuzzed |
| `SiteRegister`, `Presence`: the safety list and the attendance | Implemented and tested |
| `AttendanceAwards`, `ExperienceAward`: experience for everyone who came | Implemented and tested |
| `Progression\ExperienceJournal`: the award in tilttek/progression, once per game, one participant's taken back alone | Implemented and tested |
| The bundle: rulebook and roster in Doctrine, editing forms, the safety list on a screen | Planned, in `larp-checkin-bundle` |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements, installing and wiring with phil/checkin-bundle. |
| [Entry rules](doc/entry-rules.md) | The participants, what the rules read, the rules of each checkpoint and their refusals. |
| [On the site](doc/on-site.md) | The safety list, the attendance and the experience award. |
| [The stored forms](doc/storage.md) | The plain values the rulebook and the awards are kept in, and how they are checked. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and what is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests, the fuzz target and the benchmark. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/larp-checkin
```

```php
use Phil\Checkin\CheckpointId;
use Tilttek\LarpCheckin\CheckinBundle\LarpCredentialAttributes;
use Tilttek\LarpCheckin\CheckinBundle\RulebookAdmissionRules;
use Tilttek\LarpCheckin\EntryDesk;
use Tilttek\LarpCheckin\EntryRulebook;
use Tilttek\LarpCheckin\EntryRules;
use Tilttek\LarpCheckin\LarpAttributes;
use Tilttek\LarpCheckin\Role;

$rulebook = EntryRulebook::empty()
    ->with('gate', EntryRules::open()->withRulesQuiz()->withWaiver())
    ->with('wolves-camp', EntryRules::open()->withFactions('Wolves'))
    ->with('team-tent', EntryRules::open()->withRoles(Role::Staff));

$attributes = new LarpAttributes($roster, $rulesQuizzes, 'safety');

// The bundle's AdmissionRules and CredentialAttributes:
$admissionRules = new RulebookAdmissionRules($rulebook);
$credentialAttributes = new LarpCredentialAttributes($attributes);

// At the gate, after a refusal:
$refusals = new EntryDesk($rulebook, $attributes)->refusals('ticket-ana', CheckpointId::of('gate'));
// [EntryRefusal::RulesQuiz]: "The rules quiz is not passed on the current rules."
```

## Requirements

PHP 8.5 or later with `ext-mbstring`, phil/checkin, phil/checkin-bundle and tilttek/larp-rules-quiz.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
