<!-- phil-dev source-sha256=ff756e276630e5963b23daae932d8b84192c34961cd554c5e823bdb55d78356b -->
# Rivières

## Par la pente la plus forte

`River\River::from()` fait descendre une rivière depuis sa source, un hexagone de terre, par la pente la plus forte,
hexagone après hexagone. Les six voisins d'un hexagone sont tous à un pas, donc la pente la plus forte est la plus
grande dénivellation ; entre deux dénivellations aussi grandes, le premier voisin dans l'ordre des directions de
`tilttek/grid` l'emporte, pour que la même carte donne toujours la même rivière. `River::steepestDescent()` donne
l'hexagone suivant depuis n'importe quel hexagone, ou `null` quand aucun n'est plus bas.

```php
$river = River::from(Shoreline::atLevel($map, 0), new Axial(12, 4));

$river->hexes;   // from the source to where it stops
$river->end;     // RiverEnd::Sea, Pit, Flat or Edge
```

## Où une rivière s'arrête

| `RiverEnd` | Le dernier hexagone | Ce que fait le meneur de jeu |
|---|---|---|
| `Sea` | Est au niveau de la mer ou dessous. | Rien : la rivière atteint la mer. |
| `Pit` | A six voisins, tous plus hauts. | Il place un lac ou un gouffre. |
| `Flat` | A six voisins, aucun plus bas, un aussi haut. | Il place un marais, ou abaisse un hexagone. |
| `Edge` | Est au bord de la carte, sans voisin plus bas sur elle. | Rien : la rivière est censée quitter la carte. |

Une source au niveau de la mer ou dessous est refusée.

## Les traversées d'un trajet

`River\Crossings::of()` liste les endroits où un `Route` passe d'un hexagone hors de la rivière à un hexagone de la
rivière, chacun un `River\Crossing` avec l'hexagone, son rang sur le trajet et s'il est préparé — s'il fait partie des
hexagones donnés où un pont, un gué ou un bac est déjà inscrit. `Crossings::unprepared()` garde les autres, pour que le
meneur de jeu dise comment chacun se fait avant le départ du groupe.

Un trajet qui longe la rivière un moment la traverse une fois ; un trajet qui part de la rivière ne l'a pas traversée ;
un trajet qui boucle sur lui-même en terre ferme n'ajoute aucune traversée.
