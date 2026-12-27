<!-- phil-dev source-sha256=95fa9487627ce14802d3a3b7e322e07d5ac3911f8865607e3b44e7dcce3b5e3c -->
# Objectifs et courbes

## Un objectif

```php
$goal = new Goal(
    'novel-2026',                         // the goal's identifier
    ResourceReference::of('member', '44'), // its author
    50_000,                               // the target
    Day::fromString('2026-11-01'),        // the first day, included
    Day::fromString('2026-11-30'),        // the deadline, included
    Unit::Words,                          // what the goal counts
    Curve::linear(),                      // the default
    WritingDays::everyDay(),              // the default
    'America/Montreal',                   // the author's timezone, UTC by default
);
```

| Argument | Accepté |
|---|---|
| `$id` | De 1 à 128 lettres, chiffres, `_`, `.`, `:` ou `-`, commençant par une lettre ou un chiffre |
| `$target` | De 1 à 1 000 000 000 |
| `$start`, `$deadline` | Des `Day` espacés de 1 à 3 660 jours, les deux inclus, avec au moins un jour d'écriture entre eux |
| `$timezone` | Tout fuseau horaire que connaît PHP |

`writingDaysOfPlan()` liste dans l'ordre les jours d'écriture de l'objectif. Un objectif est une valeur : pour repousser
une échéance ou changer une courbe, enregistrez un nouveau `Goal` avec le même identifiant ; ce qui a été consigné reste.

## Unités

| `Unit` | Compte | Pour |
|---|---|---|
| `Words`, la valeur par défaut | Des mots | Un premier jet |
| `Pages` | Des pages | Un scénario, une bande dessinée, une mise en page |
| `Chapters` | Des chapitres finis | Une révision, chapitre par chapitre |
| `Scenes` | Des scènes finies | Une révision, un scénario |
| `Lines` | Des lignes | Des vers, des dialogues |
| `Minutes` | Des minutes passées | Des recherches, une révision, une habitude d'écriture |

En révision, un auteur qui coupe voit ses mots diminuer alors que le travail avance : un objectif en chapitres, en scènes
ou en minutes le montre. Chaque compte est un nombre entier : un chapitre ou une scène se consigne une fois fini, et une
heure fait 60 minutes. Un quota peut alors être de 0 certains jours : 12 chapitres sur 30 jours n'en demandent aucun la
plupart des jours.

Un objectif compte une seule unité. Un auteur qui en suit deux, les mots et les minutes, a deux objectifs, chacun avec
son plan. Pour compter dans une autre unité, commencez un objectif avec un autre identifiant : enregistré sous le même,
il prendrait pour siens les comptes consignés dans la première unité.

## Jours

Un `Day` est une date sans heure : `Day::fromString('2026-11-01')`, `Day::of($moment, $timezone)` pour la date où tombe
un moment, `plus()`, `daysUntil()`, `isBefore()`, `isAfter()`, `equals()`, `weekday()` — 1 pour lundi à 7 pour
dimanche — et `toString()`. Deux jours se comparent comme deux entiers, les jours écoulés depuis 1970-01-01. Le jour
d'aujourd'hui de l'auteur est la date dans le fuseau horaire de l'objectif : à 23 h 30 à Montréal, un compte va à ce
jour, non au lendemain en UTC.

## Jours d'écriture

```php
WritingDays::everyDay();
WritingDays::on(1, 2, 3, 4, 5);                                    // Monday to Friday
WritingDays::on(1, 3, 5)->except(Day::fromString('2026-11-11'));   // less a date set aside
```

Un jour qui n'est pas un jour d'écriture n'a pas de quota ; un auteur met de côté jusqu'à 366 dates.

## Courbes

Une courbe donne à chaque jour d'écriture un poids selon sa place parmi tous les jours d'écriture du plan :

| Courbe | Poids sur 4 jours d'écriture | Pour |
|---|---|---|
| `Curve::linear()` | 1, 1, 1, 1 | La même part chaque jour |
| `Curve::frontLoaded()` | 7, 6, 5, 4 | Un départ fort, une fin plus légère ; le premier jour pèse environ le double du dernier |
| `Curve::backLoaded()` | 4, 5, 6, 7 | Un départ doux qui monte en puissance |
| `Curve::custom([1, 0, 1])` | Étirés sur les jours | La forme propre à l'auteur : ici, une pause dans le tiers du milieu |

Une courbe personnalisée a de 1 à 366 poids de 0 à 1 000, dont un supérieur à 0 au moins. Les poids sont étirés sur les
jours d'écriture : avec trois poids et six jours, chaque poids couvre deux jours. Un jour de poids 0 ne demande rien tant
qu'il reste d'autres jours ; quand il ne reste que des jours de poids 0, ils se partagent également ce qui reste, de
sorte qu'un objectif ne demande jamais l'impossible.
