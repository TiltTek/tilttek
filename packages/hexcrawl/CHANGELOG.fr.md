<!-- phil-dev source-sha256=06ab2a3e44dbd8d42424ba0f15c622f64708712790bf8b24e250668a61027130 -->
# Journal des modifications

[English](CHANGELOG.md)

Tous les changements notables de `tilttek/hexcrawl` sont consignés dans ce fichier.

Les mises à jour suivent les principes de [Keep a CHANGELOG](https://keepachangelog.com/).

## Unreleased

La prochaine version est la 0.1.0-alpha.

### Ajouté

- `Relief\ReliefSettings` et `Relief\Octave` : le germe, la taille, la disposition, l'altitude de base et les octaves
  d'un relief, gardés avec la carte par `toArray()` et `fromArray()`, une octave changée par `withOctave()`, et les
  profils `broadRegions()` et `rugged()` à comparer sur un même germe. Le germe est en UTF-8, pour que les
  réglages s'écrivent toujours en JSON.
- `Relief\ReliefGenerator` : un bruit de valeurs par octave, tiré d'un condensé XXH3, interpolé en entiers, le même sur
  toute machine ; une autre amplitude change la hauteur des collines d'une octave sans les déplacer.
- `Relief\HeightMap` : les altitudes d'une carte, générées ou déclarées rangée par rangée, à au plus
  1 000 000 de mètres de zéro.
- `Relief\Shoreline` : le niveau de la mer fixé à la main ou par la proportion de terres, sans redessiner le relief.
- `River\River` et `River\RiverEnd` : une rivière par la plus grande dénivellation, la première direction l'emportant
  en cas d'égalité, jusqu'à la mer, une cuvette, un replat ou le bord de la carte.
- `River\Crossings` et `River\Crossing` : les traversées de rivière d'un trajet, avec les ponts et les gués déjà
  inscrits.
- `Route\Route` et `Route\Climb` : les mètres de montée et de descente d'un trajet, chacun additionné à part.
- `Route\Trace` : un tracé simplifié pour la carte régionale par Douglas-Peucker en entiers, par les étapes gardées.
- `Route\CostMap`, `Route\PathFinder` et `Route\Path` : le coût d'entrée dans chaque terrain, écrit avant la
  recherche, et le chemin le moins coûteux entre deux lieux par l'algorithme de Dijkstra, toujours le même entre deux
  chemins de même coût.
- `Route\Camp` : l'hexagone où finit une distance parcourue sur un trajet.
- `Relief\Belts` : les étages de végétation d'une carte et leurs étendues séparées.
- `Relief\Facet` : l'altitude d'un lieu sur la pente entre trois autres.
- `Island\Islands`, `Island\Island`, `Island\Outline` et `Island\CoastSide` : les îles d'une carte, reliées ou non par
  les coins, leurs côtes, les rives de leurs lacs, et où écrire leur nom.
- `Border\Border`, `Border\BorderCrossing` et `Border\Side` : les endroits où une frontière se croise, et le côté où se
  trouve un lieu.
- `Border\Frontier` : les royaumes dont la frontière passe par un village.
- `Place\MapScale` : les mètres d'un hexagone, et si deux lieux sont à une distance donnée à vol d'oiseau.
- `Place\Bearing` et `Place\Compass` : la direction d'un lieu depuis un belvédère, jamais sa distance.
- `Place\Lighthouse` : les hexagones qu'éclaire un phare, selon son secteur et sa portée.
- `Place\Relays` : le relais le plus proche de chaque hameau.
- `Place\Spacing` : des lieux tirés d'un germe, jamais plus près l'un de l'autre qu'une distance.
- `Place\EncounterZones` et `Place\EncounterZone` : les zones que couvrent des traces proches les unes des autres.
- `Limits`, `Exception\InvalidMap` et `Exception\HexcrawlExceptionInterface`.
- Les cibles de fuzz de la simplification d'un tracé et de la géométrie des lieux.
- `doc/fr/long-computations.md` : le temps de chaque calcul à ses bornes, un long tracé simplifié en tâche de fond avec
  Symfony Messenger, et une borne plus basse pour les tracés envoyés par des membres.
- Le squelette du paquet, la documentation dans `doc/` indexée par le README, et `CONTRIBUTING.md`, `SECURITY.md` et
  `CODE_OF_CONDUCT.md`, chacun avec son jumeau français à côté.
