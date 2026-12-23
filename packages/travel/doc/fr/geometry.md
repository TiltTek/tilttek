<!-- phil-dev source-sha256=2a5302bbbe1baf840f2dd7aaf672c8169f4930d5783f3d243b17545d88408c1e -->
# Cartes, marées et dérive

Ce que la meneuse prépare autour d'un voyage : le tronçon que deux groupes partagent, le chemin vers une source à
l'écart du sentier, une traversée par le bord de la carte, le temps que laisse une chaussée, une épave portée par les
courants. Rien de cela n'est requis pour planifier des étapes, et rien ne prend une vraie latitude ou longitude.

## Tronçons communs

Un `Itinerary` donne à un itinéraire les lieux que joignent ses tronçons : un lieu de plus que de tronçons, chacun un
slug, jamais le même deux fois de suite. `positions` contient les mètres du départ à chaque lieu, et `reversed()` donne
le retour.

```php
use Tilttek\Travel\Itinerary;
use Tilttek\Travel\Leg;
use Tilttek\Travel\Route;

$caravan = new Itinerary(
    ['village', 'ford', 'mill', 'pass'],
    Route::of(new Leg('road', 5_000), new Leg('forest', 7_000), new Leg('mountains', 9_000)),
);
$miners = new Itinerary(
    ['port', 'mill', 'ford', 'mine'],
    Route::of(new Leg('road', 3_000), new Leg('forest', 7_000), new Leg('hills', 4_000)),
);

$shared = $caravan->sharedWith($miners)[0];
// places: ford, mill; from 5 000 to 12 000 for the caravan, 3 000 to 10 000 for the miners; sameWay: false
```

`sharedWith()` énumère les plus longs tronçons que les deux parcourent, dans le même sens ou non, dans l'ordre du
premier itinéraire. Un tronçon est commun quand il joint les mêmes lieux par le même terrain et les mêmes mètres : deux
routes entre les mêmes villes ne sont pas un tronçon commun. Des itinéraires qui se croisent seulement à un lieu ne
partagent rien. Un tronçon qu'un itinéraire parcourt plusieurs fois est donné chaque fois.

Un tronçon commun ne dit pas que les groupes se rencontrent : comparez les `startsAt` et `endsAt` fictifs des étapes
qui couvrent ces positions dans chaque voyage avant de préparer la rencontre.

## Un détour vers une source

Un `MapPoint` est un endroit sur la carte plate d'un monde inventé : des mètres entiers à l'est (`east`) et au nord
(`north`) d'une origine que l'application choisit, au plus 40 000 000 de chaque côté. Un `Track` est un sentier tel
qu'il est dessiné, 2 à 1 001 points joints par des lignes droites.

```php
use Tilttek\Travel\Map\MapPoint;
use Tilttek\Travel\Map\Track;

$trail = Track::through(new MapPoint(0, 0), new MapPoint(3_000, 0), new MapPoint(10_000, 0));
$detour = $trail->detourTo(new MapPoint(4_000, 300));

$detour->position; // 4 000: leave the trail at kilometre 4
$detour->metres;   // 600: 300 metres there, 300 back
```

`detourTo()` trouve l'endroit du sentier le plus proche du lieu, entre deux points aussi bien que sur l'un d'eux ; le
premier atteint l'emporte en cas d'égalité. `leavesAt` est cet endroit sur la carte, `away` les mètres de là au lieu, et
`metres` ce que le détour ajoute, aller et retour par le même chemin ; 0 pour un lieu sur le sentier. Le chemin vers le
lieu est une ligne droite : il convient à un terrain dégagé, pas à un ravin.

`route($terrain)` fait du sentier un itinéraire d'un tronçon par ligne, si bien qu'une position veut dire la même chose
sur les deux. Chaque ligne compte en mètres entiers.

## Par le bord de la carte

Sur le planisphère d'un monde rond, le bord est est aussi le bord ouest. Une `WrappedMap` prend la position des deux, à
40 000 000 mètres au plus l'un de l'autre.

```php
use Tilttek\Travel\Map\MapPoint;
use Tilttek\Travel\Map\WrappedMap;

$world = new WrappedMap(-180_000, 180_000);
$crossing = $world->crossing(new MapPoint(179_000, 0), new MapPoint(-179_000, 0));

$crossing->metres;     // 2 000
$crossing->strokes;    // from 179 000 to the east edge, then from the west edge to -179 000
$crossing->leg('sea'); // one leg: the edge of the paper is no port of call
```

`crossing()` prend le chemin droit le plus court, par le bord quand il est plus court ; à distances égales, il reste sur
la carte. Ses `strokes` sont le ou les deux traits à dessiner, dans l'ordre où on les parcourt. `place()` montre un point
sorti par un bord là où il revient par l'autre ; les deux bords sont un seul lieu, montré à l'ouest. La carte reste
plate : ses distances ne sont pas corrigées pour la courbure du monde, et ses bords nord et sud ne se rejoignent pas.

## Marées

Une `Causeway` est une chaussée dégagée pendant quelques minutes avant et après chaque marée basse. Donnez-lui
n'importe quelle marée basse de la campagne, à sa minute fictive ; les autres suivent à intervalle fixe, 745 minutes
par défaut, près des marées de la Terre.

```php
use Tilttek\Travel\Sea\Causeway;

$causeway = new Causeway(lowTideAt: 14 * 60 + 30, opensBefore: 30, closesAfter: 30);
$visit = $causeway->visit(from: 14 * 60, out: 20);

$visit->lowTideAt;    // 14:30
$visit->leaveBy;      // 14:40, to be back at 15:00
$visit->minutesThere; // 20
```

`visit()` prend la minute où le groupe est prêt et les minutes de la traversée, telles que les donne
`Transport::movingMinutes()`, avec le retour à part quand il prend plus de temps. Elle donne la première ouverture qui
laisse le temps de traverser et de revenir : un groupe arrivé trop tard attend la suivante, et `departsAt` dit quand il
part. Elle donne `null` quand la chaussée ne reste jamais dégagée assez longtemps. Pour un groupe qui compte rester sur
l'île jusqu'à une autre marée, lisez seulement `closesAt`.

L'intervalle est une règle du jeu, pas une prédiction : ne l'employez jamais pour un vrai rivage.

## Une épave à la dérive

Un `Drift` porte une épave depuis un point, veille après veille. Chaque `Current` a le cap vers lequel il porte, en
degrés entiers dans le sens horaire depuis le nord, ses mètres à l'heure et ses minutes.

```php
use Tilttek\Travel\Map\MapPoint;
use Tilttek\Travel\Sea\Current;
use Tilttek\Travel\Sea\Drift;

$wreck = new Drift(new MapPoint(0, 0), startsAt: 600, currents: [
    new Current(heading: 90, metresPerHour: 3_000, minutes: 120),
    new Current(heading: 0, metresPerHour: 2_000, minutes: 60),
]);

$wreck->marks();  // at 720, 6 000 metres east; at 780, 2 000 metres north of there
$wreck->at(750);  // where the group finds it, half an hour into the second watch
```

`marks()` donne un repère daté à la fin de chaque veille, et `at()` l'endroit de l'épave à toute minute de `startsAt` à
`endsAt`. Au-delà, aucun courant n'est connu, et la minute est refusée. L'arrondi au mètre ne s'accumule pas d'une veille
à l'autre. Sur une carte dont les bords se rejoignent, passez chaque point à `WrappedMap::place()`.
