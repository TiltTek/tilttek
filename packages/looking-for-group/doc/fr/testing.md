<!-- phil-dev source-sha256=914c8fd236ca8015485170d908b7621c7e18883c9f5296920d952681367a2822 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau. Elle compare des
semaines d'un fuseau à l'autre — une plage repliée par l'un ou l'autre bout de la semaine, une heure d'été dans un seul
fuseau, un décalage d'une demi-heure, des plages qui couvrent deux fois une minute —, lit les magasins en mémoire un à
un et plusieurs à la fois, et prend chaque borne des valeurs à sa dernière valeur permise et à la première refusée.
Dans le monodépôt, Infection maintient le paquet à 100 % des mutants couverts.

## La cible de fuzz

`tests/Fuzz/announcement.php` découpe son entrée en un titre, un secteur et un message de candidature : une annonce et
un message, ou les exceptions de la bibliothèque et de `phil/listings`. Le corps s'encode toujours en JSON dans les
limites de Discord, ne mentionne personne et finit par son lien. `composer fuzz` la lance à partir du corpus sous
`tests/Fuzz/corpus`.

La cible de fuzz sur une recherche et le banc d'essai du chemin chaud sont dans `tilttek/looking-for-group-bundle`,
avec la recherche qu'ils exercent.
