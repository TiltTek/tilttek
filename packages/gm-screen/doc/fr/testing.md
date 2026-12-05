<!-- phil-dev source-sha256=e18e8b53f7c58315c7de451ce7ddb3ade335fe603c9f61b4a9c3e74985c986ea -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau : les écrans vivent dans
`Store\InMemoryScreenStore`, un index des tests contient les entrées qu'on lui donne et note ce qu'on lui a demandé, et
un observateur des tests note les événements dans l'ordre. Les adaptateurs sont testés sur de vrais catalogues de
`tilttek/reference-tables` et de `tilttek/conditions`. Dans le monodépôt, Infection maintient le paquet à 100 % des
mutants couverts.

Une application teste son propre `ScreenStore` selon les règles du [magasin](extension-points.md#le-magasin) : rien pour
un identifiant jamais conservé, un nouvel écran conservé une fois, un écran périmé refusé quand on le conserve ou le
supprime, la version augmentée de un à chaque écriture, les panneaux relus dans l'ordre donné avec leurs placements, et
les écrans d'une campagne lus par identifiant jusqu'à la limite. Elle teste ses propres index pour une entrée présente et
une entrée absente.

## Bancs d'essai

`tests/Benchmark/ScreenBench.php` mesure, sur le plus grand écran que prend la bibliothèque — 48 panneaux, dont les deux
tiers nomment 64 tables ou états et le reste 20 000 caractères de règles, chacun placé après le précédent —, l'écran vu
par son maître de jeu, un panneau placé ailleurs puis remis par le service, et l'écran entier vérifié et ordonné de
nouveau par un seul changement. Depuis la racine du monodépôt :

```sh
composer bench
```
