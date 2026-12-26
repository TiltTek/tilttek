<!-- phil-dev source-sha256=a2caac830dac4c94aa423009f9ea138237def7d52c59301f1afc2db8fbf5aff5 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau. Elle prend chaque
borne des valeurs à sa dernière valeur permise et à sa première refusée, refuse chaque caractère de contrôle et
bidirectionnel, publie des éditions, les lit comme différents joueurs, et vérifie ce qui a changé pour chacun. Dans le
monodépôt, Infection maintient le paquet à 100 % des mutants couverts.

## Tester du code qui utilise le manuel

Utilisez `Store\InMemoryHandbookStore`.

## La cible de fuzz

`tests/Fuzz/handbook.php` tire une action de chaque groupe de trois octets de son entrée — publier une édition dont le
texte de la première section est ces octets, marquer une édition lue, oublier un joueur — pour l'un de trois joueurs :
des résultats ou l'exception propre à la bibliothèque, jamais une autre erreur. Un changement refusé n'écrit rien, les
éditions sont numérotées à leur tour, un joueur ne lit jamais une section qui ne lui est pas destinée, par un lien ou
autrement, la dernière lecture ne recule jamais, et un changement ne nomme qu'une section que le joueur a lue.
`composer fuzz` la lance à partir du corpus sous `tests/Fuzz/corpus`.
