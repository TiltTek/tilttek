<!-- phil-dev source-sha256=64274b630e19dbfa94761e2412e94114949068ab74a41b5405fd34bb62029f99 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/travel` seront consignés dans ce fichier.

Les mises à jour devraient suivre les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Non publié

### Ajouté

- `HazardTable` et `HazardCell` : des tables de dangers qui se souviennent, comme la « hex flower » : un marqueur va
  d'une case à l'autre une fois par étape, selon les poids, et la case où il arrive nomme le danger. `TravelRules` en
  prend une en dernier argument, à la place du tirage selon le poids, et `hazard()` trouve un danger par son
  identifiant ; `Planner::plan()` prend la case de départ, `Journey::$startCell` et `Stage::$cell` gardent le
  parcours, et `continueFrom()` repart de la case atteinte. Le mouvement est tiré après le jet de chance, du générateur
  propre à l'étape : des règles sans table planifient les mêmes voyages qu'avant, et le parcours ne dépend que de la
  graine, des numéros des étapes et de la case de départ.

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
