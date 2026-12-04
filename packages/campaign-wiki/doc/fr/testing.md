<!-- phil-dev source-sha256=9302bdc8965535acb4d9fad69c81862037b137b17d4bc46117d44f77315c0cc0 -->
<!-- phil-dev source-sha256=0 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau : les pages vivent dans
`Store\InMemoryWikiStore`, les secrets dans le magasin en mémoire de `tilttek/player-knowledge`. Les tests prennent
chaque borne à sa dernière valeur permise et à la première refusée. Dans le monodépôt, Infection maintient le paquet à
100 % des mutants couverts.

Une application teste son propre `WikiStoreInterface` selon les règles du [magasin](extension-points.md#le-magasin) :
rien pour un identifiant jamais conservé, une nouvelle page conservée une fois, une page périmée refusée à
l'enregistrement et à la suppression, une page jamais déplacée vers une autre campagne, une clé de nom portée par une
autre page refusée, les noms et les mentions d'une page qui suivent son dernier enregistrement et s'effacent avec elle,
une apparition conservée une fois par genre et par référence, et chaque liste dans l'ordre où elle a été conservée.

## La cible de fuzzing

`tests/Fuzz/mentions.php` est la cible de fuzzing des mentions : tout texte est refusé avec les exceptions de la
bibliothèque, quand il n'est pas en UTF-8, ou coupé en morceaux qui se recollent au texte, sans deux morceaux simples de
suite ni aucun vide, chaque mention avec une clé. `composer fuzz` l'exécute.

## Bancs d'essai

`tests/Benchmark/WikiBench.php` bâtit un wiki de 2 000 pages, chacune de 20 blocs mentionnant cinq autres pages, un bloc
sur quatre derrière un secret, puis lit une page comme un joueur qui connaît la moitié des secrets, liste les pages qui
la mentionnent et coupe un bloc de 20 000 caractères en ses mentions. Sur PHP 8.5 sans cache d'opcodes, avec le magasin
des tests : la page en environ 0,1 ms, « mentionné dans » en environ 1,1 ms, le long bloc en environ 0,5 ms.
