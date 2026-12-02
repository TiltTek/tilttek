<!-- phil-dev source-sha256=7bf3cd8755c151876a26c4c81e0db98a8242f6e6c57ce075f544b9f6d2637fa6 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau : les documents sont
construits dans le code, le journal est celui en mémoire de `tilttek/activity` et l'horloge est la `MockClock` de
`symfony/clock`. Les tests prennent chaque borne à sa dernière valeur permise et à la première refusée. Dans le
monodépôt, Infection maintient le paquet à 100 % des mutants couverts.

## Tester le code qui lit les quêtes

Construisez l'enregistreur sur un `Journal` au-dessus d'une `InMemoryActivityLog`, enregistrez des positions, puis lisez
les totaux du journal, l'état des quêtes ou la progression d'un objectif. Une `MockClock` fait avancer le rythme
régulier d'un objectif à travers l'année.

## La cible de fuzzing

`tests/Fuzz/book-shelf.php` est la cible de fuzzing de l'étagère lue à partir de valeurs simples : tout texte JSON
donne une étagère ou `InvalidReadingQuest`, jamais une autre erreur, et chaque livre lu se retrouve sous son
identifiant. `composer fuzz` la lance.

## Le banc d'essai

`tests/Benchmark/ReadingBench.php` mesure une position de lecture pour le plus grand document, 20 000 blocs : trouver le
livre sur une étagère de 100 000 livres, enregistrer la position et construire les activités qu'elle donne, en pages et
en minutes. `composer bench` le lance.
