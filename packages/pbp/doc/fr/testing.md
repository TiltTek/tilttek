<!-- phil-dev source-sha256=c83bedee95d424857abd78a0c334dcb82086502fa793d66abc23152912e5908b -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau. Elle prend chaque
borne des valeurs à sa dernière valeur permise et à sa première refusée, joue des scènes librement et à tour de rôle,
avec des absences, des tours passés, des chuchotements, des messages cachés et l'archive, et lance les dés d'un message
avec un moteur à graine. Dans le monodépôt, Infection tient le paquet à 100 % des mutants couverts.

## Tester du code qui mène une partie par messages

Utilisez `Store\InMemoryPbpStore`, passez à `PlayByPost` un `Random\Randomizer` à moteur à graine comme `Mt19937`, et
donnez à chaque message une date fixe.

## La cible de fuzz

`tests/Fuzz/pbp.php` tire du premier octet de son entrée si la partie prend les liens, puis une action de chaque groupe
de trois octets qui suit, dont asseoir et retirer des joueurs : des résultats ou l'exception de la bibliothèque, jamais
une autre erreur. Les messages sont numérotés sans trou et datés dans l'ordre, un message qui a lancé des dés n'est
jamais modifié, un joueur ne lit jamais un chuchotement qui n'est pas le sien ni un message caché, ni une scène une fois
retiré de la partie, la scène que lit un joueur compte les messages de son fil et a le résumé tel que gardé, le tour
reste chez un participant, et une partie qui ne prend pas de liens n'en garde aucun. `composer fuzz` la lance à partir
du corpus sous `tests/Fuzz/corpus`.
