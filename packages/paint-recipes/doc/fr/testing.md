<!-- phil-dev source-sha256=1d4c03400090611257fd1d79dddbfff96ad71896aca10f09f0468abda2183cbc -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau. Elle prend chaque
borne des valeurs à sa dernière valeur permise et à sa première refusée, écrit, révise, partage, adapte et retire des
recettes, lit ce qui manque sur une étagère, et vérifie ce que l'auteur et un autre membre peuvent voir et faire. Dans
le monodépôt, Infection tient le paquet à 100 % des mutants couverts.

## Tester du code qui se sert des recettes

Utilisez `Store\InMemoryRecipeStore`.

## La cible de fuzz

`tests/Fuzz/recipes.php` tire une action de chaque groupe de trois octets de son entrée — écrire, réviser, partager,
adapter ou retirer une recette, ajouter, retirer ou marquer une peinture, déclarer ou oublier deux noms d'un pot, ôter
un nom des adaptations — comme l'auteur ou comme un autre membre : des résultats ou l'exception de la bibliothèque,
jamais une autre erreur. Un changement refusé n'écrit rien, personne ne change une recette qui n'est pas la sienne, un
autre membre ne voit que ce qui est partagé, une adaptation laisse les photos derrière et garde son origine tant que
l'auteur n'en ôte pas son nom, ce qui manque à une recette n'est jamais sur l'étagère, et ce qui est à racheter est
marqué presque vide. `composer fuzz` la lance à partir du corpus sous `tests/Fuzz/corpus`.
