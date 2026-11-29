<!-- phil-dev source-sha256=eef7b0aa005d9177270382d91cf9b1fcb65851158cd066cd769510ea0120f298 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau : les fiches vivent
dans le magasin des tests de `tilttek/character-sheet`, et les fins dans `Store\InMemoryEndingStore`. Les tests prennent
chaque borne à sa dernière valeur permise et à la première refusée. Dans le monodépôt, Infection maintient le paquet à
100 % des mutants couverts.

Une application teste son propre `EndingStoreInterface` selon les règles du [magasin](extension-points.md#le-magasin) :
rien pour un identifiant jamais gardé, une nouvelle fin gardée une fois, une seconde fin ouverte d'une fiche refusée,
une fin périmée refusée à l'enregistrement et à l'effacement, la version augmentée de un à chaque écriture, et chaque
liste dans l'ordre où elle a été gardée la première fois.

## La cible de fuzzing

`tests/Fuzz/frozen-sheet.php` est la cible de fuzzing des fiches figées qu'un magasin relit : tout document JSON est
refusé avec les exceptions de la bibliothèque, ou donne une fiche figée qui s'écrit de nouveau avec les mêmes valeurs.
`composer fuzz` la lance.

## Bancs d'essai

`tests/Benchmark/EndingsBench.php` lit la première page du mémorial d'une campagne de 2 000 fins, comme un membre la
lit, fige une fiche de 500 objets, et relit cette fiche figée à partir de ses valeurs simples. Sur PHP 8.5 sans cache
d'opcodes, avec les magasins des tests : la page en environ 2,4 ms, le figement en environ 0,8 ms, la lecture en environ
0,4 ms.
