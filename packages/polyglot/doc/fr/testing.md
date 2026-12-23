<!-- phil-dev source-sha256=585c556509e4e8220627f47e55dee7659fb7e5359913acc49f89ef4cc304d70d -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau. Elle lit les mots
qu'un personnage saisit d'une phrase à plusieurs maîtrises, chaque tirage à sa dernière valeur manquée et à sa première
saisie, vérifie à chaque maîtrise de 0 à 100 qu'une plus haute saisit tous les mots qu'en saisit une plus basse, et
prend chaque borne des valeurs à sa dernière valeur permise et à la première refusée. Dans le monodépôt, Infection
maintient le paquet à 100 % des mutants couverts.

## Tester du code qui montre des messages

Donnez au message une graine fixe : la même graine donne les mêmes mots. Testez un personnage à la maîtrise 0 et un à
100 pour les deux bouts, qui ne dépendent d'aucun tirage ; pour une maîtrise partielle, lisez le texte une fois et
gardez-le comme valeur attendue.

## La cible de fuzz

`tests/Fuzz/message.php` tire la maîtrise du premier octet de son entrée et le contenu du reste : une compréhension ou
`InvalidLanguage`, jamais une autre erreur. Le texte garde la longueur du contenu, chacun de ses caractères est celui
du contenu ou le glyphe d'un mot masqué ; à 0 il ne montre ni lettre ni chiffre, à 100 il est le contenu.
`composer fuzz` la lance à partir du corpus sous `tests/Fuzz/corpus`.

## Le banc d'essai

`tests/Benchmark/InterpreterBench.php` mesure le plus long message, 64 Kio de mots, saisi à moitié par un personnage.
`composer bench` le lance.
