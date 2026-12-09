<!-- phil-dev source-sha256=53ddc6809f0ec52e092549c177ec1a2e51df26897fcb7ad6fe67644c9c385314 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, tourne sans noyau, sans base de données et sans réseau, sur un projet des
tests — Aloy, en trois étapes, sur un budget de 450 CAD, pour une convention en août — et la réserve de son auteur.
Les tests prennent chaque borne à sa dernière valeur permise et à la première refusée, suivent chaque étape par tous
ses états, vérifient qu'un projet fini refuse tout changement sauf trois, et lisent chaque refus des formes stockées
depuis le début de son message. Dans le monodépôt, Infection tient le paquet à 100 % des mutants couverts.

## Tester du code qui se sert d'un projet

Construire un `Project` avec `Project::start()` et quelques étapes, ou en lire un depuis une forme stockée avec
`ProgressCodec` ; passer soi-même les instants, la bibliothèque ne lisant jamais l'horloge.

## La cible de fuzz

`tests/Fuzz/project.php` lit la forme stockée d'un projet, ou d'une réserve quand la forme tient `materials`, depuis
n'importe quel texte JSON : une valeur ou `InvalidCosplayProgress`, jamais une autre erreur. Une forme réécrite se
relit dans la même forme ; l'avancement compte les étapes, la chronologie tient chaque photo dans l'ordre où elles ont
été prises, et les photos des étapes faites en font partie. `composer fuzz` la lance depuis le corpus sous
`tests/Fuzz/corpus`.

## Le banc

`tests/Benchmark/CosplayProgressBench.php` mesure, sur un projet de 200 étapes de 50 photos chacune, 1 999 dépenses et
1 999 usages de matériaux : la forme stockée relue, une dépense de plus, une étape faite, et la chronologie de ses
10 000 photos. `composer bench` le lance.
