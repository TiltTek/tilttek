<!-- phil-dev source-sha256=eccc0fce4cdff1c9de92d230af10e605c224dd9fda656eed12cd9f610bece3f8 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau. Elle prend chaque
borne des valeurs à sa dernière valeur permise et à sa première refusée, joue une petite campagne dont les enveloppes
s'ouvrent l'une l'autre, fixe la feuille et l'export que lisent le meneur et les joueurs, ramène une campagne de son
export et falsifie ce fichier ligne par ligne. Dans le monodépôt, Infection maintient le paquet à 100 % des mutants
couverts.

## Tester du code qui lit une campagne à héritage

Utilisez `Store\InMemoryLegacyCampaignStore`, et donnez à chaque changement une `Occasion` à date fixe.

## Les cibles de fuzz

`tests/Fuzz/campaign.php` prend les éléments en jeu dans le premier octet de son entrée, puis une enveloppe, une semaine
ou un changement dans chaque groupe de trois octets qui suit : des changements ou l'exception de la bibliothèque, jamais
une autre erreur. Le journal est numéroté à partir de 1 sans trou et daté dans l'ordre, rien de détruit ne revient,
aucune enveloppe dont la condition est remplie ne reste scellée après un changement, la feuille des joueurs ne montre
aucun élément que la table n'a jamais vu ni rien de l'intérieur d'une enveloppe scellée, et l'export du meneur, restauré
ailleurs, donne la même campagne.

`tests/Fuzz/export.php` lit son entrée comme le JSON d'un export : une campagne ou l'exception de la bibliothèque, jamais
une autre erreur, et une campagne lue s'exporte de nouveau telle quelle.

`composer fuzz` lance les deux depuis le corpus sous `tests/Fuzz/corpus`.
