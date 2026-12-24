<!-- phil-dev source-sha256=7f89126c7b7d5efab9046e30b687c4a4b8b5ec3d23610456d8b4a1e4d75cb2d6 -->
# Trajets et tracés

## Les trajets

`Route\Route` est la suite des hexagones que traverse un groupe, chacun voisin du précédent : de 1 à 10 000
hexagones. `length()` donne ses pas.

## Montée et descente

`Route\Climb` additionne les mètres de montée et de descente d'un trajet, chacun à part : deux trajets entre les mêmes
lieux à la même altitude peuvent différer d'un col que le groupe monte puis redescend. `Climb::along()` lit les
altitudes sur une `HeightMap` ; `Climb::ofAltitudes()` prend les altitudes déclarées par le meneur de jeu, dans l'ordre,
de −1 000 000 à 1 000 000 mètres. Aucune des deux ne les lisse : les altitudes d'une carte imaginaire sont exactes.

```php
$pass = Climb::ofAltitudes([200, 350, 250, 300, 200]);
$pass->ascent;   // 200
$pass->descent;  // 200
```

## Le chemin le moins coûteux

`Route\CostMap` garde les règles de déplacement, écrites avant la recherche : `CostMap::fromTerrains()` prend les
terrains rangée par rangée et ce que coûte l'entrée dans un hexagone de chacun, de 1 à 10 000. Personne ne passe par un
terrain sans coût. `costOf()` donne le coût d'un hexagone, `null` là où personne ne passe.

`Route\PathFinder::cheapest()` donne le `Path` le moins coûteux entre deux lieux, avec son trajet (`route`) et son coût
(`cost`), ou `null` quand aucun ne les relie. Une route plus longue l'emporte sur un marais quand elle coûte moins :

```php
$map = CostMap::fromTerrains(OffsetLayout::OddRows, [
    ['road', 'road',  'road',  'road',  'road'],
    ['road', 'marsh', 'marsh', 'marsh', 'road'],
], ['road' => 1, 'marsh' => 5]);

$path = PathFinder::cheapest($map, new Axial(0, 1), new Axial(4, 1));
$path?->cost;            // 5, by the road; 16 straight through the marsh
$path?->route->length(); // 5 steps
```

Le premier hexagone ne coûte rien, et un groupe peut quitter un hexagone où personne n'entre. Entre deux chemins de même
coût, les hexagones atteints les premiers passent les premiers, dans l'ordre des directions de `tilttek/grid` : la même
carte donne toujours le même chemin. Un chemin de plus de 10 000 hexagones, possible dans un labyrinthe sur une très
grande carte, est refusé comme le serait un trajet.

La recherche est l'algorithme de Dijkstra. Les règles de chaque moyen de transport, la fatigue et les aléas relèvent de
`tilttek/travel` : donnez à ce paquet les coûts qui en découlent.

## Où finit une journée de marche

`Route\Camp::after()` donne le bivouac d'un groupe après une distance parcourue sur son trajet, virage après virage,
avec une `Place\MapScale` qui dit ce que mesure un hexagone. C'est la distance parcourue, pas le coût du terrain.

```php
$camp = Camp::after($route, 11_000, new MapScale(Orientation::Pointy, 2000));
$camp->hex;      // the last hexagon reached
$camp->index;    // 5, its index on the route
$camp->beyond;   // 1000 metres walked past its centre
$camp->left;     // 0; the metres left to walk when the route ends first
```

## Les tracés de la carte régionale

`Route\Trace` est un chemin dessiné sur la carte locale — une piste, une rivière, une frontière —, de 1 à 10 000
hexagones, chacun à au plus 1 024 de l'origine sur chaque axe. `simplified()` donne les rangs des hexagones que garde la
carte régionale, par l'algorithme de Douglas-Peucker sur les centres des hexagones : les deux bouts d'une section
restent ; quand un hexagone est plus loin que la tolérance du segment qui les joint, le plus éloigné reste et chaque
côté est simplifié à nouveau. Un hexagone dont la projection tombe au-delà d'un bout est mesuré depuis ce bout.

La tolérance est en dixièmes de la distance entre les centres de deux voisins, de 0 à 1 000. Les étapes — un gué, une
halte — coupent d'abord le tracé en sections : le tracé simplifié passe par elles quelle que soit la tolérance.

```php
$track = new Trace($hexes);                    // 80 hexagons from the village to the abbey
$track->simplified(10, [$ford]);               // [0, $ford, 79]
$track->simplifiedHexes(10, [$ford]);          // the same, as hexagons
$track->hexes;                                 // the whole track, for the local map and its length
```

Les distances se comparent en entiers, sans racine carrée : le tracé simplifié est le même sur toute machine.

Dans le pire cas, le temps croît avec le carré du nombre d'hexagones : 17,9 secondes pour 10 000. Simplifiez un long tracé
en tâche de fond, et fixez une borne plus basse pour les tracés envoyés par des membres : voir
[Calculs longs](long-computations.md).
