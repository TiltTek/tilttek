<!-- phil-dev source-sha256=5e5eb78a45429a3578d0ec27c2b75c31f38e6591c01bb209137010270dc7fd19 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Relief\ReliefSettings` | Le germe, la taille, la disposition, l'altitude de base et les octaves d'un relief, gardés avec la carte. |
| `Relief\Octave` | Une échelle du relief : une longueur d'onde en hexagones et une amplitude en mètres. |
| `Relief\ReliefGenerator` | Dessine la `HeightMap` des réglages, la même sur toute machine. |
| `Relief\HeightMap` | L'altitude de chaque hexagone d'une carte rectangulaire. |
| `Relief\Shoreline` | Le niveau de la mer d'une carte d'altitudes, fixé à la main ou par proportion de terres, et ses terres. |
| `Relief\Belts` | Les étages de végétation d'une carte d'altitudes, et leurs étendues séparées. |
| `Relief\Facet` | La pente entre trois lieux d'altitude connue. |
| `River\River` | Une rivière depuis sa source par la pente la plus forte. |
| `River\RiverEnd` | Où une rivière s'arrête : la mer, une cuvette, un replat ou le bord de la carte. |
| `River\Crossings` | Les traversées de rivière d'un trajet, préparées ou non. |
| `River\Crossing` | Une traversée : l'hexagone, son rang sur le trajet, et si elle est préparée. |
| `Route\Route` | Les hexagones que traverse un groupe, chacun voisin du précédent. |
| `Route\Climb` | Les mètres de montée et de descente d'un trajet. |
| `Route\Trace` | Un chemin de la carte locale, et sa forme simplifiée pour la carte régionale. |
| `Route\CostMap` | Ce que coûte l'entrée dans chaque hexagone d'une carte. |
| `Route\PathFinder` | Trouve le chemin le moins coûteux entre deux lieux. |
| `Route\Path` | Un chemin trouvé : son trajet et son coût. |
| `Route\Camp` | Où un groupe s'arrête après une distance parcourue sur son trajet. |
| `Island\Islands` | Liste les îles d'une carte à son niveau de la mer. |
| `Island\Island` | Une île : ses hexagones, où écrire son nom, sa côte et ses lacs. |
| `Island\Outline` | Une ligne fermée de côtés : une côte ou la rive d'un lac. |
| `Island\CoastSide` | Un côté d'un hexagone avec de l'eau en face. |
| `Border\Border` | La frontière d'un royaume, de borne en borne. |
| `Border\BorderCrossing` | Un endroit où une frontière se croise ou se touche. |
| `Border\Side` | Où se trouve un lieu par rapport à une frontière : dedans, dessus ou dehors. |
| `Border\Frontier` | Trouve les royaumes dont la frontière passe par un lieu. |
| `Place\MapScale` | Comment se tiennent les hexagones d'une carte, et ce qu'ils mesurent. |
| `Place\Bearing` | Donne la direction d'un lieu depuis un belvédère. |
| `Place\Compass` | Les huit directions d'un indice. |
| `Place\Lighthouse` | Un phare, son secteur et sa portée. |
| `Place\Relays` | Donne à chaque hameau son relais le plus proche. |
| `Place\Spacing` | Répartit des lieux sur une carte, jamais plus près l'un de l'autre qu'une distance. |
| `Place\EncounterZones` | Réunit des traces en zones, et liste celles qui restent seules. |
| `Place\EncounterZone` | Une zone : ses hexagones et ses traces. |
| `Limits` | Les bornes de chaque valeur que reçoit la bibliothèque. |
| `Exception\HexcrawlExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidMap` | Une valeur que la bibliothèque refuse. |
