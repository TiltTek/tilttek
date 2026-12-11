<!-- phil-dev source-sha256=89beafe3e1323c836e894a9a965adce46442411b92b1e76c7250a0d3d29be518 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau. Elle prend chaque
borne des valeurs à sa dernière valeur permise et à sa première refusée, fait avancer et reculer des figurines, lit le
progrès et l'historique d'un mois, et vérifie ce que le propriétaire et un autre membre peuvent voir et faire. Dans le
monodépôt, Infection tient le paquet à 100 % des mutants couverts.

## Tester du code qui se sert de la collection

Utilisez `Store\InMemoryMinisStore`, et donnez à chaque passage et à chaque photo une date fixe.

## La cible de fuzz

`tests/Fuzz/collection.php` tire une action de chaque groupe de trois octets de son entrée — ajouter, faire passer,
relier, partager, ajouter ou retirer une photo, retirer une entrée —, comme le propriétaire ou un autre membre : des
résultats ou l'exception de la bibliothèque, jamais une autre erreur. Un changement refusé n'écrit rien, personne ne
change une entrée qui n'est pas la sienne, une entrée compte toujours autant de figurines qu'elle en a, un autre membre
ne voit que ce qui est partagé, et l'historique donne bien où en sont les figurines. `composer fuzz` la lance à partir
du corpus sous `tests/Fuzz/corpus`.
