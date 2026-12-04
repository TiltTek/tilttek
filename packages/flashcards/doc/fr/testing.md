<!-- phil-dev source-sha256=3a7cec0bd5fc2e5f428ddc3fa2f13f96a31d2a614da5c0f323a8e86109d88035 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau : les systèmes, les
règles et les tables sont construits dans le code. Les tests prennent chaque borne à sa dernière valeur permise et à la
première refusée. Dans le monodépôt, Infection maintient le paquet à 100 % des mutants couverts.

## La cible de fuzzing

`tests/Fuzz/answer-check.php` est la cible de fuzzing de la vérification des réponses : toute entrée, coupée à son
premier saut de ligne en une réponse saisie et une réponse attendue, donne un verdict sans erreur ; un verdict exact
vaut dans les deux sens, et un texte qui contient une lettre ou un chiffre est exact contre lui-même. `composer fuzz`
l'exécute.

## Le banc d'essai

`tests/Benchmark/StudyBench.php` mesure un paquet de 10 000 cartes, dont la moitié révisées et une sur dix de
celles-ci échue : la construction d'une session, la comparaison du paquet avec les empreintes gardées, et la
vérification d'une réponse saisie de 200 caractères comparés lettre par lettre. `composer bench` l'exécute.
