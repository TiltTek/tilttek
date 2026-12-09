# Installation

```sh
composer require tilttek/larp-checkin
```

The package needs PHP 8.5 or later with `ext-mbstring`, phil/checkin, phil/checkin-bundle, whose gates it guards, and
tilttek/larp-rules-quiz, whose clearance it reads. It holds no bundle of its own and no state: the application keeps
the roster, the rulebook and the awards, and registers the two adapters under `CheckinBundle\` in phil/checkin-bundle.

## Wiring

```yaml
# config/services.yaml
services:
    Tilttek\LarpCheckin\Contract\Roster: '@App\Larp\RegistrationsRoster'

    Tilttek\LarpCheckin\EntryRulebook:
        factory: ['@App\Larp\RulebookStore', 'rulebook']

    Tilttek\LarpCheckin\LarpAttributes:
        arguments:
            $quiz: 'safety'

    # What phil/checkin-bundle reads at each gate.
    Phil\CheckinBundle\Application\Contract\AdmissionRules: '@Tilttek\LarpCheckin\CheckinBundle\RulebookAdmissionRules'
    Phil\CheckinBundle\Application\Contract\CredentialAttributes: '@Tilttek\LarpCheckin\CheckinBundle\LarpCredentialAttributes'
    Tilttek\LarpCheckin\CheckinBundle\RulebookAdmissionRules: ~
    Tilttek\LarpCheckin\CheckinBundle\LarpCredentialAttributes: ~

    Tilttek\LarpCheckin\EntryDesk: ~
    Tilttek\LarpCheckin\SiteRegister: ~
    Tilttek\LarpCheckin\AttendanceAwards: ~
```

- `App\Larp\RegistrationsRoster` implements `Contract\Roster` from the application's registrations.
- `App\Larp\RulebookStore::rulebook()` reads the stored form back with `EntryRulebook::fromArray()`.
- `Tilttek\LarpRulesQuiz\RulesQuizzes` is the service of tilttek/larp-rules-quiz; `$quiz` names the quiz of the game.
- An application that already gives attributes of its own passes its service to `LarpCredentialAttributes` as `$others`:
  its attributes stay beside the library's, which live under `attributes['larp']`.
