<!-- phil-dev source-sha256=dbd1848a085fe7534c4abe08ec95dd2da6383e77ddf17b383f84ebedeaa95c60 -->
# Voyages

## Itinéraires

Un `Leg` est un tronçon d'un seul terrain : un slug de terrain — des lettres minuscules et des chiffres joints par des
traits d'union simples, 64 octets au plus — et 1 à 10 000 000 mètres entiers. Une `Route` contient 1 à 1 000 tronçons
dans l'ordre où on les parcourt ; une position y est un nombre de mètres depuis son départ. Aucune coordonnée sur une
vraie carte n'est requise.

| Méthode | Donne |
|---|---|
| `Route::of($leg, ...$legs)` | Un itinéraire de ces tronçons. |
| `reversed()` | Le retour, ses tronçons dans l'autre ordre. |
| `from($position)` | Le reste de l'itinéraire depuis une position, de 0 jusqu'à sa fin exclue ; un tronçon est coupé là où tombe la position. |
| `terrainAt($position)` | Le terrain sous une position ; là où deux tronçons se rejoignent, celui qui commence là. |

## Transports et coût du terrain

Un `Transport` a un identifiant, une vitesse en terrain facile de 100 à 200 000 mètres à l'heure, et un coût pour
chaque terrain qu'il franchit : un pourcentage du temps que prend un terrain facile, de 10 à 10 000 ; 100 sur une
route, 250 là où un tronçon prend deux fois et demie plus de temps. Un terrain que le transport ne nomme pas ne se
franchit pas : planifier un itinéraire qui le traverse lance `ImpassableTerrain`.

| Méthode | Donne |
|---|---|
| `canCross($terrain)`, `costOf($terrain)` | Si le transport franchit un terrain, et son coût. |
| `blockedOn($route)` | Les terrains d'un itinéraire qu'il ne franchit pas, chacun une fois. |
| `movingMinutes($route)` | Les minutes de déplacement à pleine vitesse, arrondies vers le haut, ou `null` quand l'itinéraire est bloqué. |
| `quickest(...$routes)` | L'itinéraire qu'il parcourt en le moins de minutes, le premier donné en cas d'égalité, ou `null`. |

La même carte donne des chemins différents à des transports différents : le col court convient aux marcheurs, tandis
que le chariot gagne du temps en suivant la vallée.

## Règles

`TravelRules` fixe comment un voyage se planifie :

| Partie | Forme |
|---|---|
| `id`, `version` | Un slug, et un à trois nombres joints par des points, comme `1.0`. |
| `travelMinutes` | 1 à 1 440 minutes de déplacement dans une étape. |
| `stageMinutes` | La durée fictive d'une étape, repos et nuits compris : au moins ses minutes de déplacement et 60, au plus 10 080. |
| `hazardChance` | 0 à 100 pour cent de chance d'un danger sur une étape. |
| `paces` | Une `PaceRule` pour chaque `Pace` — lente, normale, rapide — par sa valeur. |
| `hazards` | 0 à 200 `Hazard`, chaque identifiant une fois. |
| `rationsPerTraveller` | 0 à 100 rations que chaque voyageur mange dans une étape. |
| `fatiguePenalty` | 0 à 10 pour cent de vitesse perdue par point de fatigue. |
| `table` | Une `HazardTable` dont les cases nomment les dangers, ou `null` pour les tirer selon leur poids. |

Une `PaceRule` donne la vitesse, de 10 à 400 pour cent de celle du transport ; la fatigue qu'elle ajoute par étape, de
-9 à 9, sous zéro quand le groupe récupère ; et les points qu'elle ajoute à la chance d'un danger, de -100 à 100.

Un `Hazard` a un identifiant que l'application nomme et décrit, un poids de 1 à 1 000 face aux autres, les terrains
où il peut survenir (aucun veut dire partout), et ce qu'il coûte : 0 à 1 440 minutes de déplacement perdues, 0 à 9
points de fatigue, 0 à 1 000 rations.

La fatigue d'un groupe va de 0 à 9. Avec au plus 9 points de 10 pour cent, un groupe garde au moins le dixième de sa
vitesse.

Les règles sont versionnées : une table qui change ses règles publie une nouvelle version, et un voyage planifié selon
les anciennes est rejoué selon elles. `StandardRules` donne des règles pour commencer, écrites pour cette bibliothèque
et liées à aucun jeu publié :

| Partie | Standard |
|---|---|
| Une étape | 8 heures de déplacement sur 24. |
| Dangers | Une étape sur cinq ; piste perdue, tempête, rations gâtées, éboulement, gué inondé, bourbier, tempête de sable, eaux agitées. |
| Allures | Lente : 75 % de la vitesse, 1 point de fatigue récupéré, 5 points de danger en moins ; normale : telle quelle ; rapide : 130 %, 1 point de fatigue, 10 points de danger en plus. |
| Rations et fatigue | Une ration par voyageur et par étape ; 5 % de vitesse perdue par point de fatigue. |
| Terrains | Route, sentier, plaine, forêt, collines, montagnes, marais, désert, rivière, mer. |
| Transports | À pied (4 km/h), cheval (6 km/h), chariot (3,5 km/h, ni montagnes, ni marais, ni déserts), bateau (5 km/h, rivières et mers seulement). |

## Étapes

`Planner::plan()` prend un itinéraire, un transport, une allure, une graine, le nombre de voyageurs (1 à 1 000), la
minute fictive du départ (0 à 10^15) et la fatigue du groupe à ce moment (0 à 9). Il découpe l'itinéraire depuis son
départ, étape après étape :

1. L'étape tire son danger : un jet de 1 à 100 sous la chance des règles plus celle de l'allure, puis un danger parmi
   ceux du terrain sous le groupe, selon leur poids ; avec une table de dangers, le danger de la case où arrive le
   marqueur, s'il peut survenir sur ce terrain.
2. Le retard du danger, au plus les minutes de déplacement de l'étape, est pris sur les minutes de déplacement.
3. Le groupe avance pendant les minutes qui restent, à la vitesse du transport fois le pourcentage de l'allure fois ce
   que la fatigue laisse, chaque terrain le ralentissant selon son coût. Un tronçon prend des minutes entières,
   arrondies vers le haut.
4. La fatigue change selon l'allure et le danger, entre 0 et 9 ; les rations sont celles des voyageurs plus celles
   que coûte le danger.

Une `Stage` contient son numéro, l'allure choisie, ses positions `from` et `to` et ses `metres`, ses `startsAt` et
`endsAt` fictifs, ses `travelMinutes` et `delayMinutes`, le danger tiré ou `null`, la fatigue après elle, ses rations,
si elle arrive (`arrives`), et la case de la table de dangers où elle est arrivée (`cell`), ou `null` sans table. Une
étape dure les `stageMinutes` des règles ; la dernière finit à l'arrivée. Une étape dont le retard prend toutes les
minutes de déplacement laisse le groupe sur place. Un voyage de plus de 1 000 étapes est refusé.

Le retour se planifie depuis `Route::reversed()` : sur un sentier de 23 km à 10 km par jour, les nuits de l'aller
tombent aux kilomètres 10 et 20 depuis le village, celles du retour à 10 et 20 depuis la mine, pas à 3 et 13.

`Planner::continueFrom($journey, $afterStage, $pace, $transport)` planifie la suite d'un voyage depuis l'endroit où le
groupe se trouve après une étape : depuis la fin de cette étape, à sa fin fictive, avec sa fatigue, avec une nouvelle
allure et, au besoin, un nouveau transport. Ses étapes continuent de compter depuis l'étape suivante ; leurs positions
sont des mètres le long du reste de l'itinéraire. Avec une table de dangers, le marqueur repart de la case où il est
arrivé à cette étape.

## Tables de dangers

Une table qui se souvient, comme la « hex flower » : le danger d'une étape dépend de celui d'avant, si bien qu'une
tempête suit souvent un temps instable et qu'une accalmie tend à durer. Une `HazardTable` contient 1 à 100
`HazardCell` et la case où part le marqueur. Une case a un identifiant, l'identifiant d'un danger des règles ou `null`
pour une case calme, et 1 à 20 mouvements : les cases où le marqueur peut aller ensuite, elle-même comprise, chacune
avec un poids de 1 à 1 000. Chaque mouvement mène à une case de la table, et chaque danger qu'une case nomme est un
danger des règles.

```php
use Tilttek\Travel\HazardCell;
use Tilttek\Travel\HazardTable;

$weather = new HazardTable('calm', [
    new HazardCell('calm', null, ['calm' => 4, 'unsettled' => 2]),
    new HazardCell('unsettled', null, ['calm' => 2, 'unsettled' => 2, 'storm' => 2]),
    new HazardCell('storm', 'storm', ['unsettled' => 3, 'storm' => 3]),
]);
```

Donnée à `TravelRules` comme `table`, elle remplace le tirage selon le poids. À chaque étape, après le jet de chance, le
marqueur se déplace une fois depuis sa case, selon les poids ; la case où il arrive nomme le danger. Le jet de chance
décide toujours si le danger frappe, et le terrain s'il peut y survenir : mettez la chance à 100 pour laisser la table
décider seule. Le marqueur se déplace à chaque étape, frappée ou non.

`Planner::plan()` prend en dernier argument la case où se trouve le marqueur au départ, le départ de la table quand
c'est `null` ; une case est refusée quand les règles n'ont pas de table. `Journey::$startCell` la garde, pour le rejeu.

## La graine

Chaque étape tire de son propre générateur — `Xoshiro256**` amorcé par le SHA-256 de l'identifiant des règles, de leur
version, de la graine et du numéro de l'étape, joints par des octets nuls. Les mêmes règles, graine, itinéraire,
transport, allure et état de départ donnent le même voyage ; une étape garde son tirage quand les étapes d'avant
changent. Un `Journey` garde l'identifiant et la version des règles, la graine, l'itinéraire, le transport, les
voyageurs, le départ, la fatigue de départ et la case de départ, pour que l'application les enregistre et le rejoue.

Avec une table de dangers, le mouvement du marqueur est tiré du même générateur, après le jet de chance : des règles
sans table tirent exactement ce qu'elles tiraient avant. Le parcours se transmet d'une étape à l'autre, mais ne dépend
que de la graine, des numéros des étapes et de la case de départ, jamais de l'allure, de l'itinéraire ou des dangers
survenus : un changement d'allure au milieu d'un voyage laisse le marqueur où il était.

## Temps fictif et temps réel

Le temps fictif se compte en minutes depuis un minuit que l'application choisit. `Journey::minutes()` est le temps
fictif du départ à l'arrivée ; `Journey::days()` les minuits franchis, les jours dont avancer un calendrier, comme le
`CurrentDate::advancedBy()` de tilttek/fantasy-calendar.

Le temps réel est celui de la table. `TravelLog::of($journey)` commence un journal ; `played($at)` joue l'étape
suivante à un `DateTimeImmutable` réel, jamais avant l'étape d'avant. `fictionalNow()` est la fin de la dernière étape
jouée, ou le départ ; `playedAt($number)`, `firstPlayedAt()`, `lastPlayedAt()` et `realSeconds()` lisent le côté réel.
Trois semaines de route peuvent prendre une soirée, et une journée dangereuse trois séances.

Ce que le groupe a choisi — son allure, son transport — et ce que le hasard a apporté — les dangers — restent
distincts sur chaque étape.
