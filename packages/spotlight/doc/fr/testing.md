<!-- phil-dev source-sha256=357db7b74406d39a4219d679364324b5bc7b05924e5821f6ab4577ed252517c3 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau : les tables vivent
dans `Store\InMemoryTableStore`, et l'heure est la `MockClock` de `symfony/clock`, avancée par chaque test jusqu'à
l'instant qu'il lui faut. Dans le monodépôt, Infection maintient le paquet à 100 % des mutants couverts.

Une application teste son propre `TableStore` contre les règles du [magasin](extension-points.md#le-magasin) : rien pour
un identifiant jamais gardé, une table neuve gardée une fois, une table périmée refusée, la version augmentée de un à
chaque écriture, et la visibilité, la politique, la file, les joueurs et les instants relus à la milliseconde près.

## Bancs d'essai

`tests/Benchmark/SpotlightBench.php` construit la vue d'une table pleine — 20 joueurs, 19 mains levées — comme le fait
un écran à chaque changement, et passe 1 000 scènes à une table de six. Sur PHP 8.5 sans cache d'opcodes : la vue en
environ 0,05 ms, les 1 000 scènes en environ 18 ms, le magasin en mémoire.
