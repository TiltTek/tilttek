<!-- phil-dev source-sha256=612cfafed913826ed2ada2826bcaba7999d86f817184af75bfb94f4a7a412e73 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau. Les ambiances et
les mélanges sont testés avec un générateur aléatoire à graine, et avec des intervalles aux bornes égales, pour que
chaque repère soit connu. Dans le monodépôt, Infection maintient le paquet à 100 % des mutants couverts.
