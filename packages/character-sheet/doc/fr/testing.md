<!-- phil-dev source-sha256=e37b0cf8a3328731791b887a3042bc811b0ac8f24ee39fb65d0002b3c1677cb7 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau : les feuilles vivent
dans `Store\InMemorySheetStore`, et le système de jeu des tests est construit en mémoire avec `tilttek/rpg-systems`.
Les tests prennent chaque borne à sa dernière valeur permise et à la première refusée. Dans le monodépôt, Infection
maintient le paquet à 100 % des mutants couverts.

Une application teste son propre `SheetStore` contre les règles du [magasin](extension-points.md#le-magasin) : rien pour
un identifiant jamais gardé, une nouvelle feuille gardée une seule fois, une feuille périmée refusée à l'enregistrement
et à l'effacement, la version augmentée de un à chaque écriture, et les objets, les charges et les champs de campagne
relus dans leur ordre et avec leurs types.

## La cible de fuzzing

`tests/Fuzz/formula.php` est la cible de fuzzing des formules : tout texte est refusé par les exceptions de la
bibliothèque, ou donne une formule dont le texte canonique se relit en le même texte canonique, les mêmes noms et la
même valeur. `composer fuzz` l'exécute.

## Bancs d'essai

`tests/Benchmark/SheetBench.php` calcule une feuille complète — 6 attributs, 60 valeurs dérivées, 4 réserves, 200 objets
dont 40 équipés — comme le fait une page à chaque affichage, construit les règles de ce système comme le fait un
*worker* au réchauffement, et lit une formule. Sur PHP 8.5 sans cache d'opcodes : la feuille en environ 0,28 ms, les
règles en environ 1,8 ms, une formule en environ 0,03 ms.
