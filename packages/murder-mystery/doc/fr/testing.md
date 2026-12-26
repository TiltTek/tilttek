<!-- phil-dev source-sha256=4022e7d23ddf90a547b1582944cefdfb3c61255f6db23a98cb0541b1884794cc -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau. Elle prend chaque borne
des valeurs à sa dernière valeur permise et à la première refusée, joue une soirée de la distribution au dénouement, et
vérifie ce que l'hôte, chaque invité et un inconnu peuvent voir et faire. Dans le monodépôt, Infection maintient le
paquet à 100 % des mutants couverts.

## Tester du code qui utilise la bibliothèque

Utilisez `Store\InMemoryMysteryStore`, et un petit scénario de deux ou trois personnages sur quelques tours.

## La cible de fuzz

`tests/Fuzz/party.php` tire un coup de chaque groupe de trois octets de son entrée — distribuer, reprendre un rôle,
commencer, ouvrir un tour, remettre un indice, accuser, révéler, accueillir un retardataire, remplacer un invité — comme
l'hôte, un invité ou un inconnu : des résultats ou l'exception de la bibliothèque, jamais une autre erreur. Un coup
refusé n'écrit rien, seul l'hôte fait avancer la soirée, un invité ne lit aucune partie de son livret au-delà du tour
atteint ni un indice destiné à un autre personnage, un personnage est joué une seule fois, un nouveau venu n'hérite
d'aucune accusation, et la solution reste cachée jusqu'au dénouement. `composer fuzz` la lance depuis le corpus sous
`tests/Fuzz/corpus`.
