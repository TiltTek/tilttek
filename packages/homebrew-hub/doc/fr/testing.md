<!-- phil-dev source-sha256=a7d319e2907ef240f9c7c0adf74f3bae374809d7c6e31834fd99b92f7943fd0a -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau : les créations maison
et les abonnements vivent dans `Store\InMemoryHomebrewStore` et `Store\InMemorySubscriptionStore`, les règles des tables
dans le dépôt en mémoire de `tilttek/table-rules`, et l'heure est la `MockClock` de `symfony/clock`, avancée par chaque
test jusqu'au moment dont il a besoin. Dans le monodépôt, Infection maintient le paquet à 100 % des mutants couverts.

Une application teste ses propres dépôts selon les règles de [ceux-ci](extension-points.md#le-dépôt-des-créations-maison) :
rien pour un identifiant jamais gardé, une création maison ou un abonnement neuf gardé une fois, un état périmé refusé,
la version relevée de un à chaque écriture, une recherche qui répond comme le disent `HomebrewSearch::matches()` et
`compare()`, et chaque version, origine et appui relu tel qu'il a été gardé. Elle teste son `Contract\Transactions` par
une adoption dont l'abonnement est refusé : les règles de la table restent telles qu'elles étaient.

## Fuzzing

`tests/Fuzz/draft-json.php` est la cible de fuzzing de `Codec\DraftJson`, lancée par `composer fuzz` dans le monodépôt :
tout texte donne un brouillon qui s'écrit et se relit à l'identique, ou est refusé avec `InvalidHomebrew`, jamais avec une
autre exception.

## Bancs d'essai

`tests/Benchmark/HomebrewHubBench.php` cherche une page des plus appuyées parmi 1 000 créations maison, lit la mise à
jour qu'une table voit d'une création de 100 règles de 9 lignes dont la version suivante en change un tiers, et lit cette
création comme un document JSON. Sur PHP 8.5 sans cache d'opcodes : la page en environ 3 ms, le dépôt en mémoire triant
toutes les créations, la mise à jour en environ 0,8 ms et le document en environ 1,2 ms.
