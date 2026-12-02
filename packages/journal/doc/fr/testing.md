<!-- phil-dev source-sha256=7a1ffac760acf4587a565c7ae8ec0150e14309836f566a6e3920851192d0a5cb -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau : les entrées vivent
dans `Store\InMemoryJournalStore`, les secrets dans le magasin en mémoire de `tilttek/player-knowledge`, et le
répertoire et la source d'événements sont des jeux de données d'essai de la suite. Les tests prennent chaque borne à sa
dernière valeur permise et à la première refusée.

Une application teste son propre `JournalStoreInterface` selon les règles du [magasin](extension-points.md#le-magasin) :
rien pour un identifiant jamais conservé, une nouvelle entrée conservée une seule fois, une entrée périmée refusée à
l'enregistrement et à la suppression, une entrée jamais déplacée vers un autre journal, et chaque liste dans l'ordre où
elle a été conservée.

## La cible de fuzzing

`tests/Fuzz/mentions.php` est la cible de fuzzing des mentions : tout texte est refusé avec les exceptions de la
bibliothèque, quand il n'est pas en UTF-8, ou découpé en morceaux qui se rejoignent pour redonner le texte, sans deux
morceaux simples de suite et sans morceau vide, chaque mention avec un nom et un texte. `composer fuzz` l'exécute.

## Bancs d'essai

`tests/Benchmark/JournalBench.php` construit un journal de 1 000 entrées publiées de 20 blocs, chaque bloc mentionnant
cinq pages, un bloc sur quatre derrière un secret, puis lit une entrée et la chronologie d'un personnage — 500
entrées — comme un joueur qui connaît la moitié des secrets, et assemble le brouillon d'une séance de 200 événements.
Sur PHP 8.5 sans cache d'opcodes, avec le magasin des tests : l'entrée en environ 0,1 ms, la chronologie en environ
45 ms, le brouillon en environ 1,4 ms.
