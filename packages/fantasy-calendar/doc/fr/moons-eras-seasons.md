<!-- phil-dev source-sha256=a661ffe339757b031fcfc7e35b182764c508e3fa216b4310876d523e0c051a85 -->
# Lunes, ères et saisons

## Lunes

Une `Moon` a un cycle comme fraction exacte de jours et le numéro d'un jour où elle est nouvelle :

```php
new Moon('red', 'Red', 25, 2, 0);                          // a cycle of 12.5 days, new on day 0
Moon::ofDecimalCycle('moon', 'Moon', '29.530588', 730_124); // the same, written as a decimal number
```

La fraction est gardée sous forme irréductible ; `decimalCycle()` la réécrit comme nombre décimal quand elle a au plus
six décimales.

Sa phase un jour donné est l'un des huit cas de `Phase` — `New`, `WaxingCrescent`, `FirstQuarter`, `WaxingGibbous`,
`Full`, `WaningGibbous`, `LastQuarter`, `WaningCrescent` —, chacun couvrant un huitième du cycle centré sur son moment
exact, calculé avec des entiers :

```php
$calendar->moonPhases($day);                 // ['red' => Phase::Full, 'pale' => Phase::New]
$moon->phaseOn($day->number);
$moon->nextPhase($day->number, Phase::Full); // the first day from this one with a full moon, or null
```

`nextPhase()` donne null quand le cycle est si court qu'il saute la phase : un cycle de deux jours ne montre que des
nouvelles lunes et des pleines lunes.

### Deux lunes ensemble

`nextTogether()` trouve les prochains jours où deux lunes montrent la même phase — deux pleines lunes par défaut —,
jusqu'à 100 à la fois :

```php
$white = new Moon('white', 'White', 6, 1, 1);   // full on day 4, then every 6 days
$red = new Moon('red', 'Red', 8, 1, -2);        // full on day 2, then every 8 days
$white->nextTogether($red, 0, count: 2)->days;  // [10, 34]
$white->nextTogether($red, 0, Phase::New);      // the next day both are new
```

Ensemble, deux lunes montrent de nouveau les phases d'un jour après le plus petit commun multiple des numérateurs de
leurs cycles. Quand cette période tient dans un million de jours, la recherche la couvre, et `never` est vrai quand elle
ne trouve aucun jour : une lune rouge pleine au jour 3, puis tous les 8 jours, n'est pleine que les jours impairs, la
blanche que les jours pairs. Au-delà de cette période, la recherche s'arrête après un million de jours ; elle trouve les
jours de la plupart des paires bien avant, et sinon ne donne aucun jour, avec `never` faux et `until`, le dernier jour
cherché. Les jours sont calculés avec des entiers, cycle par cycle, pour tout cycle fractionnaire ; le jour donné se
situe à moins de 200 000 000 000 du jour 0.

## Ères

Une `Era` numérote les années à partir de sa première année, qu'elle appelle 1, jusqu'à l'ère suivante. Une ère sans
première année vient en premier et compte à rebours les années avant la première ère datée : la dernière année avant
cette ère est son année 1.

```php
// Before the Founding, Founding from year 1, Kings from year 300.
$calendar->yearInEra(0);                     // EraYear(before, 1)
$calendar->yearInEra(299);                   // EraYear(founding, 299)
$calendar->yearInEra(300);                   // EraYear(kings, 1)
$calendar->yearFromEra('kings', 5);          // 304
```

Un calendrier sans ères, ou une année avant la première ère quand aucune ère ne compte à rebours, donne un `EraYear`
sans ère, l'année telle que le calendrier la numérote. `yearFromEra()` refuse une ère inconnue et une année que l'ère
n'atteint pas.

## Saisons

Une `Season` commence un mois et un jour que toute année a — pas un jour bissextile —, et dure jusqu'au début de la
saison suivante. Les saisons d'un calendrier viennent dans l'ordre de l'année ; la dernière se prolonge dans l'année
suivante jusqu'à la première.

```php
$season = $calendar->seasonOn($day);
$season->season->id;                         // 'winter'
$season->climateZone;                        // the climate zone of the calendar, or null
$season->day;                                // 26: the 26th day of the season
$season->length;                             // 89: its days this time
```

Un calendrier sans saisons donne null.

## Le port des saisons

`Contract\SeasonSource` est le port par lequel ce qui produit la météo du monde lit la saison et la zone climatique d'un
jour. `Calendar` l'implémente à partir de ses propres saisons et de sa zone climatique. Une application dont les régions
ou les plans ont leurs propres saisons implémente elle-même le port et donne celui-là à la météo à la place.

Les identifiants des saisons et de la zone climatique sont ceux qu'utilisent les tables de météo de l'application.
