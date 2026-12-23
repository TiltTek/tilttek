<!-- phil-dev source-sha256=ed722916c546e7fa912b12f102a1e6cd56946f389a5ace5d5e94970a09825a86 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/travel` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

La prochaine version est la 0.2.0-alpha.

### Ajouté

- `Itinerary` et `SharedStretch` : un itinéraire avec les lieux que joignent ses tronçons, et les tronçons que deux
  itinéraires parcourent tous deux, quel que soit le sens de chacun.
- `Map\MapPoint`, `Map\Track` et `Map\Detour` : un sentier dessiné sur une carte plate et inventée, où le quitter pour
  atteindre un lieu comme une source, et les mètres que le détour ajoute.
- `Map\WrappedMap`, `Map\Crossing` et `Map\Stroke` : le chemin le plus court entre deux lieux d'une carte dont les bords
  est et ouest se rejoignent, dessiné en deux traits par le bord et gardé en un seul tronçon.
- `Sea\Causeway` et `Sea\CausewayVisit` : une chaussée que chaque marée basse dégage, la dernière minute pour repartir et
  les minutes à passer de l'autre côté.
- `Sea\Drift`, `Sea\Current` et `Sea\DriftMark` : une épave portée par les courants, avec un repère daté à la fin de
  chaque veille et sa place à toute minute entre les deux.
- Une cible de fuzz, `geometry`.

## 0.1.0-alpha - 2026-12-11

### Ajouté

- `Leg` et `Route` : les tronçons d'un voyage, un terrain et des mètres entiers chacun ; `reversed()`, `from()` le
  reste de l'itinéraire depuis une position, `terrainAt()`.
- `Transport` : une vitesse en terrain facile et un coût par terrain, en pour cent ; un terrain non nommé est
  infranchissable ; `movingMinutes()` et `quickest()` comparent les chemins vers un même endroit.
- `Pace`, `PaceRule`, `Hazard` et `TravelRules` : des règles versionnées avec la durée de déplacement et la durée
  fictive d'une étape, la chance de danger, ce que chaque allure fait à la vitesse, à la fatigue et aux dangers, des
  dangers pondérés par terrain avec leur retard, leur fatigue et leurs rations, les rations d'un voyageur et la vitesse
  perdue à la fatigue.
- `HazardTable` et `HazardCell` : des tables de dangers qui se souviennent, comme la « hex flower » : un marqueur va
  d'une case à l'autre une fois par étape, selon les poids, et la case où il arrive nomme le danger. `TravelRules` en
  prend une en dernier argument, à la place du tirage selon le poids, et `hazard()` trouve un danger par son
  identifiant ; `Planner::plan()` prend la case de départ, `Journey::$startCell` et `Stage::$cell` gardent le
  parcours, et `continueFrom()` repart de la case atteinte. Le mouvement est tiré après le jet de chance, du générateur
  propre à l'étape : des règles sans table tirent selon le poids, et le parcours ne dépend que de la graine, des
  numéros des étapes et de la case de départ.
- `Planner`, `Journey` et `Stage` : les étapes découpées depuis le départ de l'itinéraire donné, en arithmétique
  entière ; le danger de chaque étape tiré de son propre générateur, amorcé par les règles, leur version, la graine et
  le numéro de l'étape ; `continueFrom()` la suite d'un voyage depuis l'endroit où se trouve le groupe ; des minutes
  fictives et les jours franchis ; une cible de fuzz.
- `TravelLog` : les étapes jouées, chacune avec son heure réelle, et le temps fictif atteint.
- `StandardRules` : des règles, dix terrains et quatre transports, écrits pour cette bibliothèque.
- `Exception\TravelExceptionInterface`, `Exception\InvalidTravel` et `Exception\ImpassableTerrain`.
- Le squelette du paquet : `composer.json`, `phil-dev.php` et `composer-dependency-analyser.php`.
- La documentation dans `doc/`, un fichier par sujet, indexée par le README.
- `CONTRIBUTING.md`, `SECURITY.md` et `CODE_OF_CONDUCT.md`.
