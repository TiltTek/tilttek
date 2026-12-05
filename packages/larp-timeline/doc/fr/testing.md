<!-- phil-dev source-sha256=d3f9fda8d607c1a8ca80bc0f59e030a9da9ed9212c9754ce762886315cfa58a5 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, tourne sans noyau, sans base de données et sans réseau : le calendrier des tests a
un mois de fête dans les seules années bissextiles, et l'horloge est la `MockClock` de `symfony/clock`. Les tests
prennent chaque borne à sa dernière valeur permise et à la première refusée, et vérifient que deux entrées d'une rangée
de frise ne partagent jamais un jour, en aussi peu de rangées que le jour le plus chargé en demande. Dans le monodépôt,
Infection tient le paquet à 100 % des mutants couverts.

## Tester du code qui révèle des entrées

Construisez un `TimelineReader` sur une `MockClock`, lisez `seenBy()` et `nextReveal()`, avancez l'horloge au-delà de la
révélation, puis lisez `revealedSince()`.

## Les cibles de fuzzing

`tests/Fuzz/world-date.php` lit une date du monde de n'importe quel texte : une date ou `InvalidLarpTimeline`, jamais
une autre erreur ; une date réécrite se relit en la même date, et ses jours vont vers l'avant. `tests/Fuzz/timeline.php`
lit de la même façon la forme stockée d'une ligne du temps de n'importe quel texte JSON, la réécrit en la même forme, et
demande le statut de chaque entrée. `composer fuzz` les lance depuis le corpus sous `tests/Fuzz/corpus`.

## Le banc

`tests/Benchmark/LarpTimelineBench.php` mesure, sur 10 000 entrées de toutes précisions et de toutes bornes, la forme
stockée relue, l'ordre du monde, ce qu'un joueur voit, la frise d'un siècle et le statut d'une entrée. `composer bench`
le lance.
