<!-- phil-dev source-sha256=41d96a4bad2b7f477ccd664568a7251a47807af951a9d6ae7ee948da16a8c8cf -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau. Elle prend chaque
borne des valeurs à sa dernière valeur permise et à sa première refusée, explore une petite campagne comme le meneur et
comme des joueurs qui en savent plus ou moins, fixe les éléments donnés à Cytoscape.js, et laisse quelqu'un d'autre
écrire dans le magasin entre ce que le service lit et ce qu'il écrit. Dans le monodépôt, Infection maintient le paquet à
100 % des mutants couverts.

## Tester du code qui lit les relations

Utilisez `Store\InMemoryRelationshipStore`, et construisez directement un `KnowledgeSnapshot` de
tilttek/player-knowledge : `true` pour le meneur, ou les secrets connus, par identifiant.

## La cible de fuzz

`tests/Fuzz/graph.php` prend la profondeur, les secrets que le lecteur connaît et le moment montré dans le premier octet
de son entrée, puis un personnage, un lien, un changement, d'autres secrets pour un lien, ou la fin d'un lien ou d'un
personnage dans chaque groupe de trois octets qui suit : un graphe ou l'exception de la bibliothèque, jamais une autre
erreur. Dans le graphe autour d'un personnage comme dans celui de la campagne, chaque personnage montré est visible,
chaque lien joint deux personnages du graphe, est visible avec ses deux bouts et a l'attitude du moment, et le graphe
tient dans sa limite ; chaque lien autour d'un personnage est dans le graphe de la campagne. `composer fuzz` la lance
depuis le corpus sous `tests/Fuzz/corpus`.
