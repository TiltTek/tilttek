<!-- phil-dev source-sha256=a41a20afcaf3b69baa00b42abd1e9a05756931930f850161b768ab7b2b5f2f1c -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau : les tables vivent dans
`Store\InMemoryPresenceStore`, et le temps est le `MockClock` de `symfony/clock`, avancé par chaque test à la
milliseconde dont il a besoin — la dernière d'un délai d'expiration ou d'un délai de grâce, et la suivante. Dans le
monodépôt, Infection maintient le paquet à 100 % des mutants couverts.

Une application teste son propre `PresenceStore` contre les règles du [magasin](extension-points.md#le-magasin) : rien
pour un identifiant jamais gardé, une table neuve gardée une fois, une table périmée refusée, la version augmentée de un
à chaque écriture, et la politique, le statut, l'étiquette, les membres, les connexions et les moments relus à la
milliseconde.

## Bancs d'essai

`tests/Benchmark/PresenceBench.php` construit la vue d'une table pleine — 40 membres avec 5 onglets chacun — comme
l'écran de chaque membre le fait à chaque changement, balaie cette table comme le fait un planificateur toutes les
quelques secondes, et joue une soirée de 1 000 battements avec un balayage tous les dix. Sur PHP 8.5 sans cache
d'opcodes : la vue en environ 0,15 ms, le balayage en environ 0,18 ms, les 1 000 battements en environ 9 ms, le magasin
en mémoire.
