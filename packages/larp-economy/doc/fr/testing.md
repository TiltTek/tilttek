<!-- phil-dev source-sha256=ab87525c7295f151336c5e475f2fcf064c1e18da00e61b5e5c753227779d6ad5 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, tourne sans noyau, sans base de données et sans réseau : les pièces et les points
vivent dans l'`InMemoryLedger` de `tilttek/points`, et l'horloge est la `MockClock` de `symfony/clock`. L'apparieur est
comparé à une recherche exhaustive sur 300 cas tirés. Les tests prennent chaque borne à sa dernière valeur permise et à
la première refusée. Dans le monodépôt, Infection tient le paquet à 100 % des mutants couverts.

## Tester du code qui déplace des pièces

Construisez `Economy` sur un `InMemoryLedger`, un répartiteur qui garde les événements et une horloge qu'on peut
avancer ; frappez, payez, puis lisez les soldes, le relevé et les événements. Construisez `DonationDrive` sur un
`Points` du même grand livre.

## Les cibles de fuzzing

`tests/Fuzz/coin-system.php` lit un système de pièces de n'importe quel texte JSON : un système ou
`InvalidLarpEconomy`, jamais une autre erreur ; un système réécrit se relit au même système, et un montant découpé en
pièces vaut le montant. `tests/Fuzz/pledge.php` lit de même la forme stockée d'une promesse, et la réécrit à la même
forme. `composer fuzz` les lance depuis les germes nommés de `tests/Fuzz/corpus/<target>/`, seules entrées
validées : celles que le fuzzer trouve, nommées par leur MD5, restent hors de git.

## Le banc d'essai

`tests/Benchmark/LarpEconomyBench.php` mesure le plus grand appariement — 200 promesses de 1 000 lots, 10 000 unités —,
un système de pièces lu et un montant découpé, des pièces frappées puis payées, et une promesse relue de sa forme
stockée. `composer bench` le lance.
