<!-- phil-dev source-sha256=c1e57346089c5a335e6f34c6426606492806dfaceff58445b1c64ad77eb19eed -->
# tilttek/larp-checkin

**Accueillir les joueurs d'un GN aux portes de phil/checkin-bundle : des règles d'entrée comme la décharge et le quiz
des règles, qui est encore sur le terrain, et de l'expérience pour tous ceux qui sont venus.**

tilttek/larp-checkin est une bibliothèque PHP simple qui amène un GN aux portes de phil/checkin-bundle. L'équipe écrit
les règles d'entrée de chaque point de contrôle comme des valeurs — le questionnaire sur les règles réussi sur les
règles en vigueur, la décharge signée, la majorité, certains rôles, certaines factions — et le bundle les évalue à la
porte, en ligne ou hors ligne, sur ce que la bibliothèque lui dit de chaque participant. Le bénévole qui voit un refus
apprend quelle règle garde le joueur dehors. À partir du registre des portes, la bibliothèque dresse la liste de qui
est encore sur le terrain, pour la sécurité, et donne de l'expérience à tous ceux qui sont venus, en un seul
enregistrement.

- **Des règles d'entrée comme valeurs** : `EntryRules` et `EntryRulebook`, écrites comme les règles ExpressionLanguage
  de phil/checkin-bundle, jamais tapées comme expressions par l'équipe.
- **Ce que lisent les règles** : `LarpAttributes`, que `CheckinBundle\LarpCredentialAttributes` donne au bundle : le
  participant, le rôle, la faction, la majorité, la décharge et l'autorisation de tilttek/larp-rules-quiz.
- **Pourquoi quelqu'un reste dehors** : `EntryDesk`, les refus d'un point de contrôle, toujours d'accord avec le
  bundle.
- **Qui est sur le terrain** : `SiteRegister`, la liste de sécurité et la présence, lues dans le registre de
  phil/checkin par lots.
- **De l'expérience pour tous ceux qui sont venus** : `AttendanceAwards` et `ExperienceAward`, un enregistrement par
  partie, à partir de la présence que les portes ont consignée.
- **Formes stockées vérifiées** : versionnées, chaque clé vérifiée, la place de chaque refus nommée ; fuzzées.
- **Sûre dans un worker** : valeurs immuables, services sans état.

## État

| Partie | État |
|---|---|
| `Participant`, `Role`, `Contract\Roster`, `Store\InMemoryRoster` : qui tient un titre d'accès | Implémenté et testé |
| `LarpAttributes` : ce que lisent les règles du bundle, avec le questionnaire sur les règles | Implémenté et testé |
| `CheckinBundle\LarpCredentialAttributes`, `CheckinBundle\RulebookAdmissionRules` : les ports de phil/checkin-bundle | Implémenté et testé |
| `EntryRules`, `EntryRulebook`, `EntryDesk`, `EntryRefusal` : les règles d'entrée et leurs refus | Implémenté et testé, fuzzé |
| `SiteRegister`, `Presence` : la liste de sécurité et la présence | Implémenté et testé |
| `AttendanceAwards`, `ExperienceAward` : de l'expérience pour tous ceux qui sont venus | Implémenté et testé |
| `Progression\ExperienceJournal` : le don dans tilttek/progression, une fois par partie, celui d'un participant repris seul | Implémenté et testé |
| Le bundle : règles et liste des participants dans Doctrine, formulaires d'édition, liste de sécurité à l'écran | Prévu, dans `larp-checkin-bundle` |

## Documentation

| Document | Ce qu'il couvre |
|---|---|
| [Installation](doc/fr/installation.md) | Prérequis, installation et câblage avec phil/checkin-bundle. |
| [Règles d'entrée](doc/fr/entry-rules.md) | Les participants, ce que lisent les règles, les règles de chaque point de contrôle et leurs refus. |
| [Sur le terrain](doc/fr/on-site.md) | La liste de sécurité, la présence et le don d'expérience. |
| [Les formes stockées](doc/fr/storage.md) | Les valeurs simples où sont gardés les règles et les dons, et comment elles sont vérifiées. |
| [Points d'extension](doc/fr/extension-points.md) | Ce qu'une application peut remplacer ou ajouter, et ce qui est stable. |
| [Exceptions](doc/fr/exceptions.md) | Les exceptions et leurs messages. |
| [Tests](doc/fr/testing.md) | Les tests, la cible de fuzz et le banc. |
| [Référence](doc/fr/reference.md) | Chaque type public, avec son rôle. |

## Démarrage rapide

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

## Prérequis

PHP 8.5 ou plus récent avec `ext-mbstring`, phil/checkin, phil/checkin-bundle et tilttek/larp-rules-quiz.

## Contribuer

Les contributions sont les bienvenues sur le monodépôt PHIL : lisez le [guide de contribution](CONTRIBUTING.fr.md) et
le [code de conduite](CODE_OF_CONDUCT.fr.md). Signalez une vulnérabilité en privé, comme l'explique la
[politique de sécurité](SECURITY.fr.md), jamais dans un ticket public.

## Licence

MIT, © Philippe Gamache, faisant affaire sous le nom Le Gnome Archiviste ; un projet Tilttek. Voir [LICENSE](LICENSE).
