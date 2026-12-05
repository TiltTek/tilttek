<!-- phil-dev source-sha256=72ee1c34a5ff3a148231bd84aee64a2291b9a98d287d60a32169b8e6b7b1077a -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau : le livre est lu à
partir de valeurs simples, les objets vivent dans l'`InMemoryInventory` de `tilttek/crafting`, les fabrications dans
`InMemoryJobStore`, et l'horloge est la `MockClock` de `symfony/clock`. Des magasins scénarisés rejouent une coupure et
une requête simultanée. Les tests prennent chaque borne à sa dernière valeur permise et à la première refusée. Dans le
monodépôt, Infection maintient le paquet à 100 % de mutants couverts.

## Tester le code qui fabrique

Bâtissez `LarpCrafter` sur un `InMemoryInventory` garni des objets voulus, un `InMemoryJobStore`, un répartiteur qui
enregistre les événements et une horloge qu'on peut déplacer. Démarrez une fabrication, avancez l'horloge au-delà de
`readyAt`, récupérez, puis lisez les événements, l'inventaire et la fabrication.

## La cible de fuzzing

`tests/Fuzz/larp-recipe-book.php` est la cible de fuzzing du livre lu à partir de valeurs simples : tout texte JSON
donne un livre ou `InvalidLarpCrafting`, jamais une autre erreur ; un livre réécrit se relit au même livre ; et les
règles de chaque recette nomment cette recette. `composer fuzz` l'exécute à partir du corpus sous `tests/Fuzz/corpus`.

## Le banc d'essai

`tests/Benchmark/LarpCrafterBench.php` mesure un livre de 1 000 recettes lu avec ses règles, une fabrication minutée de
500 objets démarrée puis récupérée, les recettes démarrables d'un livre de 1 000, une fabrication relue de sa forme
stockée, et une carte signée puis vérifiée. `composer bench` l'exécute.
