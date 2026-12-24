<!-- phil-dev source-sha256=0fd3069b694a3b342ebbdf97f11f8bdb44546a968c3796e777020934b8c19a99 -->
# Lieux

## L'échelle d'une carte

`Place\MapScale` dit comment se tiennent les hexagones d'une carte et ce qu'ils mesurent, en mètres entre les centres de
deux voisins, de 1 à 100 000. `OffsetLayout::orientation()` de `tilttek/grid` donne l'orientation d'une carte d'altitudes.
`isWithin()` dit si deux lieux sont à une distance donnée au plus à vol d'oiseau, de centre à centre, la distance incluse.

```php
$scale = new MapScale(OffsetLayout::OddRows->orientation(), 1000);
$scale->isWithin(new Axial(0, 0), new Axial(1, 1), 1733);   // true: √3 kilometres across a corner
```

Chaque lieu de cette page est à au plus 1 024 de l'origine sur chaque axe.

## L'indice d'un belvédère

`Place\Bearing::from()` donne la direction d'un lieu depuis un belvédère, la plus proche des huit directions de
`Place\Compass`, le haut de la carte étant le nord. Il ne donne rien d'autre, pour que la fiche des joueurs ne révèle ni
la distance ni l'hexagone. Il donne `null` quand le groupe se tient sur le lieu : l'indice a fini de servir.

```php
Bearing::from($lookout, $tower, Orientation::Pointy);   // Compass::NorthEast; translate its value in the application
```

## Le secteur d'un phare

`Place\Lighthouse` éclaire un secteur, dans le sens horaire d'un cap à un autre en degrés depuis le nord, jusqu'à sa
portée. Les deux caps et le dernier mètre sont éclairés. Deux fois le même cap éclaire le cercle entier ; un phare éteint
n'éclaire rien.

```php
$lighthouse = new Lighthouse(new Axial(0, 0), from: 350, to: 10, metres: 2000);
$lighthouse->reaches($boat, $scale);
```

Un cap rocheux qui cache la lumière n'est pas compté : `Axial::fieldOfView()` de `tilttek/grid` dit ce qui est en vue.

## Le relais de chaque hameau

`Place\Relays::nearest()` donne, pour chaque hameau, le rang de son relais le plus proche, le premier de la liste quand
deux sont aussi proches. Jusqu'à 1 000 de chaque. La distance est à vol d'oiseau : dites-le dans la légende, puisqu'un
bac ou un col fermé allonge le vrai voyage.

## Des lieux espacés

`Place\Spacing::sites()` répartit des lieux remarquables sur les hexagones donnés, jamais plus près l'un de l'autre qu'une
distance. Les candidats sont pris dans l'ordre d'un condensé XXH3 du germe et de leur hexagone, chacun gardé quand il est
assez loin de ceux déjà gardés : l'ordre dans lequel ils sont donnés ne compte pas.

```php
$sanctuaries = Spacing::sites('vale-of-ash', $coast->land(), wanted: 6, metres: 10_000, scale: $scale);
\count($sanctuaries);   // fewer than 6 when the land is too small
```

Moins de lieux que demandé est une réponse, pas une erreur : elle dit combien ont trouvé place avec ce germe, pas le
maximum que la carte pourrait contenir. Un autre germe peut en placer un de plus.

## Les zones de rencontre

`Place\EncounterZones::from()` réunit les traces d'une créature en zones. Trois traces, non alignées et chacune à la
distance donnée des deux autres ou plus près, font un triangle qui couvre chaque hexagone dont le centre est dedans ou sur
ses côtés ; des triangles qui partagent un hexagone font une seule zone. Deux troupeaux restent séparés, avec la vallée
libre entre eux, là où un seul contour autour de toutes les traces la couvrirait.

```php
$found = EncounterZones::from($tracks, metres: 2000, scale: $scale);
$found->zones[0]->hexes;    // each hexagon once, row by row
$found->zones[0]->tracks;   // the tracks on them
$found->alone;              // the tracks in no zone, to show too
```

Il prend jusqu'à 60 traces et une distance d'au plus 10 hexagones.
