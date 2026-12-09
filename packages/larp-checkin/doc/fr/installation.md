<!-- phil-dev source-sha256=8921b3bd251c20508a224a4f6eba694d1c349fd0b16fd7f8f7b7407b1d50fdad -->
# Installation

```sh
composer require tilttek/larp-checkin
```

Le paquet demande PHP 8.5 ou plus récent avec `ext-mbstring`, phil/checkin, phil/checkin-bundle, dont il garde les
portes, et tilttek/larp-rules-quiz, dont il lit l'autorisation. Il n'a aucun bundle à lui et aucun état : l'application
garde la liste des participants, les règles et les dons, et inscrit dans phil/checkin-bundle les deux adaptateurs
sous `CheckinBundle\`.

## Câblage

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

- `App\Larp\RegistrationsRoster` implémente `Contract\Roster` à partir des inscriptions de l'application.
- `App\Larp\RulebookStore::rulebook()` relit la forme stockée avec `EntryRulebook::fromArray()`.
- `Tilttek\LarpRulesQuiz\RulesQuizzes` est le service de tilttek/larp-rules-quiz ; `$quiz` nomme le questionnaire de
  la partie.
- Une application qui donne déjà ses propres attributs passe son service à `LarpCredentialAttributes` en `$others` : ses
  attributs restent à côté de ceux de la bibliothèque, qui vivent sous `attributes['larp']`.
