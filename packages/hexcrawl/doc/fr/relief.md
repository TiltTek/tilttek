<!-- phil-dev source-sha256=3b3ddfa4596066de129e1ffe929942ff89c29d36e1991e25920a2749f23bc30f -->
# Relief

## Des réglages gardés avec la carte

`Relief\ReliefSettings` réunit tout ce qui donne son relief à une carte : le germe, les colonnes et les rangées,
l'`OffsetLayout` de `tilttek/grid` qui numérote ses hexagones comme la carte imprimée, l'altitude de base, et une à huit
`Relief\Octave`. Une octave pose une colline tous les `wavelength` hexagones, haute d'au plus `amplitude` mètres : une
grande longueur d'onde dessine les grandes régions, une courte les détails du terrain.

```php
$settings = new ReliefSettings('vale-of-ash', 40, 30, OffsetLayout::OddRows, [new Octave(32, 600), new Octave(8, 120)]);

$kept = $settings->toArray();                     // a JSON-ready array, stored with the campaign map
$again = ReliefSettings::fromArray($kept);        // the same relief, drawn by another game master
$smoother = $settings->withOctave(1, new Octave(8, 40)); // finer details changed, the regions kept
```

Deux profils se comparent sur le même germe : `ReliefSettings::broadRegions()` met l'essentiel de la hauteur dans une
longue vague, `ReliefSettings::rugged()` la répartit sur des vagues courtes.

| Valeur | Bornes |
|---|---|
| Germe | 1 à 64 octets d'UTF-8 valide, pour que JSON le garde |
| Colonnes, rangées | 1 à 512 |
| Octaves | 1 à 8 |
| Longueur d'onde | 1 à 512 hexagones |
| Amplitude | 0 à 10 000 mètres |
| Altitude de base | −100 000 à 100 000 mètres |

## Le générateur

`Relief\ReliefGenerator::generate()` donne la `HeightMap` des réglages. Chaque octave est un bruit de valeurs sur la
grille décalée de la carte : un point du réseau tous les `wavelength` colonnes et rangées reçoit une hauteur de 0 à
`amplitude`, lue dans un condensé XXH3 du germe, de la place de l'octave dans la liste et du point ; un hexagone entre
deux points du réseau reçoit leur interpolation bilinéaire, arrondie à la demie supérieure. L'altitude d'un hexagone est
l'altitude de base plus chaque octave.

Tout est en entiers : les mêmes réglages donnent les mêmes altitudes sur toute machine et toute version de PHP. Une
octave d'amplitude 0 n'ajoute rien ; changer une octave ne change que sa part de chaque altitude. Une autre
amplitude change la hauteur des collines d'une octave sans les déplacer : à la moitié de l'amplitude, chacune est environ
deux fois moins haute. Une autre longueur d'onde dessine les mêmes collines plus loin ou plus près les unes des autres.
Deux octaves d'un même relief, même de valeurs égales, dessinent deux motifs, puisque la place dans la liste compte.

Une carte de 128 × 128 hexagones à trois octaves se dessine en un dixième de seconde environ ; une carte de
512 × 512 à huit octaves prend 4,6 secondes : voir [Calculs longs](long-computations.md).

## Les cartes d'altitudes

`Relief\HeightMap` garde l'altitude de chaque hexagone, en mètres. `HeightMap::fromRows()` lit les altitudes déclarées
par le meneur de jeu, de −1 000 000 à 1 000 000 mètres, rangée par rangée comme la carte imprimée numérote ses
hexagones ; le générateur rend le même type.

| Méthode | Donne |
|---|---|
| `altitudeAt(Axial)` | L'altitude d'un hexagone ; `InvalidMap` hors de la carte. |
| `contains(Axial)` | Si un hexagone est sur la carte. |
| `neighborsOf(Axial)` | Ses voisins sur la carte, dans l'ordre des directions de `tilttek/grid`. |
| `hexes()`, `altitudes()` | Chaque hexagone et chaque altitude, rangée par rangée. |

## Le niveau de la mer

`Relief\Shoreline` fixe le niveau de la mer d'une carte d'altitudes : un hexagone est une terre quand son altitude
dépasse le niveau, une mer quand elle l'atteint ou reste dessous. `Shoreline::atLevel()` prend le niveau ;
`Shoreline::forLandShare()` prend la proportion de terres, de 0 à 100 pour cent, et trouve le niveau dont les terres en
sont le plus près — sans redessiner le relief, pour comparer côte à côte un archipel et un continent avant de poser les
lieux de la campagne.

Les hexagones d'une même altitude sont tous terre ou tous mer : la proportion atteinte, `landShare()`, peut différer de
celle demandée. Entre deux niveaux aussi près de la proportion demandée, celui qui a le plus de terres l'emporte.

```php
$archipelago = Shoreline::forLandShare($map, 25);
$continent = Shoreline::forLandShare($map, 70);
$continent->land();       // the land hexagons, row by row
```

## Les étages de végétation

`Relief\Belts` découpe une carte d'altitudes en étages, des vallées aux sommets. Chaque étage commence à son altitude,
incluse, et finit sous la suivante ; le plus bas n'a pas d'altitude. `at()` donne l'étage d'un hexagone, `regions()` les
étendues séparées d'un étage : deux sommets qu'un col sépare sont deux régions.

```php
$belts = new Belts($map, 'forest', ['alpine' => 800, 'rock' => 1400]);
$belts->at(new Axial(2, 0));   // 'alpine', from 800 to 1399 metres
$belts->regions('rock');       // one list of hexagons for each summit
```

Les altitudes doivent monter d'un étage à l'autre.

## L'altitude d'un lieu sur une pente

`Relief\Facet` est la pente entre trois lieux d'altitude connue, pour une carte qui n'en a pas d'autres. `altitudeAt()`
donne l'altitude d'un lieu dans le triangle ou sur ses côtés, en proportion de ses sommets, au mètre le plus proche.

```php
$slope = new Facet(new Axial(0, 0), 300, new Axial(3, 0), 600, new Axial(0, 3), 900);
$slope->altitudeAt(new Axial(1, 1));   // 600
```

Un lieu hors du triangle est refusé : on ne sait rien de la pente à cet endroit. Trois lieux alignés ne font pas une
pente et sont refusés aussi.
