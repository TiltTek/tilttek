<!-- phil-dev source-sha256=85d89557ac0396f21fb5b39321ad16123aa76a85f5d8ababb51ce4fe1901d6dd -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, tourne sans noyau, sans base de données ni réseau, sur un gabarit de test qui a
un champ de chaque type. Les tests prennent chaque borne à sa dernière valeur permise et à la première refusée, lisent
chaque ordre dans les deux sens, et comparent le fragment HTML caractère par caractère. Dans le monodépôt, Infection
tient le paquet à 100 % des mutants couverts.

## Tester du code qui imprime des fiches

Construisez un petit gabarit et quelques personnages, lisez `held()`, `groups()` et `sheets()` d'un lot, et comparez le
fragment de `HtmlSheets` à celui attendu.

## Les cibles de fuzzing

`tests/Fuzz/template.php` lit la forme stockée d'un gabarit depuis n'importe quel texte JSON : un gabarit ou
`InvalidLarpCharacters`, jamais une autre erreur ; un gabarit réécrit se relit en la même forme, et un de ses
personnages s'imprime. `tests/Fuzz/character.php` passe de la même façon la forme stockée d'un personnage à la version
du gabarit, la réécrit en la même forme, vérifie qu'une forme lue telle quelle ne perd rien à ce passage, et imprime
les deux copies. `tests/Fuzz/resume.php` lit de la même façon la forme stockée d'un CV de GNiste, la réécrit en la
même forme, et vérifie qu'aucun lecteur autre que son titulaire ne lit une entrée cachée, ni quoi que ce soit sans
consentement. `composer fuzz` les lance depuis le corpus sous `tests/Fuzz/corpus`.

## Le banc

`tests/Benchmark/LarpCharactersBench.php` mesure, sur 1 000 personnages d'un gabarit de 60 champs, leurs formes
stockées relues, passées à un gabarit plus récent, un lot trié et groupé, et le lot imprimé en HTML. `composer bench`
le lance.
