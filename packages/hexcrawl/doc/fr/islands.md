<!-- phil-dev source-sha256=05fde16a4a3435f740aac7826f32e32b9370859666e22ed3ed05a80fbb9717f7 -->
# Îles

## Les îles d'une carte

`Island\Islands::of()` liste les îles d'une `Relief\Shoreline`, dans l'ordre de leur premier hexagone, rangée par rangée.
Déplacez le niveau de la mer et le même relief donne d'autres îles : un isthme sous l'eau en coupe une en deux.

```php
$islands = Islands::of(Shoreline::atLevel($map, 40));
\count($islands);                                               // for the legend of the map
$islands[0]->hexes;                                             // its hexagons, row by row

Islands::of(Shoreline::atLevel($map, 40), acrossCorners: true); // lands that face each other across a corner are one
```

Deux terres qui se font face par un coin, avec de l'eau des deux côtés, sont deux îles. Le meneur de jeu qui laisse un
groupe y passer à pied demande `acrossCorners`.

## Où écrire le nom

`anchor` est l'hexagone le plus loin de la côte : toujours sur la terre, même quand l'île est un croissant dont le milieu
est une baie. `room` est le nombre de pas de là à l'hexagone le plus proche hors de l'île, 1 pour une bande de terre.
Comparez-le à la longueur du nom pour choisir entre l'écrire sur l'île et l'écrire à côté. Un lac et le bord de la carte
comptent comme une côte.

## La côte et les lacs

`outlines()` donne la côte et `lakes()` la rive de chaque lac, pour qu'une carte dessinée à partir des contours montre
l'eau à l'intérieur de l'île. Un `Island\Outline` est une liste fermée d'`Island\CoastSide` : un hexagone de l'île et la
direction, de 0 à 5 comme la prend `Axial::neighbor()`, de l'eau de l'autre côté.

| Cas | Résultat |
|---|---|
| Une île dans un lac | Une autre île ; la rive du lac reste une seule ligne. |
| Une baie ouverte sur le bord de la carte | Une partie de la côte, pas un lac. |
| Une île reliée par les coins | Une côte pour chacune de ses parties. |
