<!-- phil-dev source-sha256=d439abf76d82753a42f2cc3245d43089d4f286d1334b961cf90cc608c855ec7b -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, tourne sans noyau, sans base de données ni réseau. Elle fige les altitudes d'un
jeu de réglages, pour qu'un changement du générateur se voie ; vérifie l'interpolation contre le réseau tiré à une
longueur d'onde de 1 ; prend le niveau de la mer à chaque égalité entre deux proportions ; mène des rivières à chacune
de leurs quatre fins ; et prend la simplification d'un tracé à la dernière tolérance qui garde un hexagone et à la
première qui l'écarte, à côté d'un segment, au-delà de chaque bout et sur une boucle. Elle compare l'indice d'un
belvédère et le secteur d'un phare à l'angle calculé en virgule flottante, hexagone par hexagone, et fige le chemin
choisi entre deux de même coût et les lieux tirés d'un germe. Chaque borne des valeurs est prise à sa dernière valeur
permise et à la première refusée. Dans le monodépôt, Infection tient le paquet à 100 % des mutants couverts.

## Tester du code qui dessine des cartes

Donnez aux réglages un germe fixe : les mêmes réglages donnent les mêmes altitudes. Pour une rivière ou une proportion
de terres, déclarez une petite `HeightMap` avec `fromRows()` plutôt qu'une carte générée, pour que les hexagones
attendus se lisent dans le test.

## Les cibles de fuzz

`tests/Fuzz/trace.php` prend la tolérance dans le premier octet de son entrée, une étape dans le deuxième et les
hexagones dans les paires suivantes : les rangs gardés ou `InvalidMap`, jamais une autre erreur. Les rangs montent
strictement du premier hexagone au dernier et gardent l'étape, et une tolérance plus grande n'en garde jamais plus.

`tests/Fuzz/places.php` prend un lieu dans les deux premiers octets et des hexagones dans les paires suivantes, et les
donne à `Border`, `Facet` et `EncounterZones` : une valeur ou `InvalidMap`, jamais une autre erreur. Une frontière
suivie dans l'autre sens garde le côté du lieu et autant de croisements, une altitude reste entre celles de ses sommets,
et aucune trace n'est perdue.

`composer fuzz` lance les deux depuis le corpus sous `tests/Fuzz/corpus`.
