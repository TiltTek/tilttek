<!-- phil-dev source-sha256=5b78e1660cb7993e6c73ccd7b55bcfbc828ef1f713326638c5d5d737891874f9 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau ni serveur : les services sur une même base SQLite en
mémoire, le stockage soumis au même contrat que celui de la bibliothèque en mémoire, les formulaires et chaque option de
la configuration. Dans le monodépôt, Infection la tient à 100 % des mutants couverts, contrôleurs à part.

La suite fonctionnelle, sous `tests/Functional`, couvre les contrôleurs dans une petite application avec les recettes de
`phil/ux-kit-bundle` : chaque route pour un visiteur, un membre non inscrit, un autre qui attend, un autre qui a une
place, l'animateur, celui d'une autre soirée et un gestionnaire, les formulaires sans leur jeton ou faits à la main, et
chaque page en anglais et en français.

La suite d'intégration, sous `tests/Integration`, exécute le stockage depuis deux connexions sur MySQL et PostgreSQL :
donnez à `TILTTEK_GAME_NIGHT_TEST_MYSQL_URL` et à `TILTTEK_GAME_NIGHT_TEST_POSTGRESQL_URL` des bases qu'elle peut
vider ; sans elles, elle est sautée. MariaDB n'a pas de serveur dans cette suite : seule sa collation est testée.

## Tester vos services

Employez une base SQLite en mémoire : l'outil de schéma de l'ORM crée les quatre tables. Sans l'ORM, remplacez l'alias
`Tilttek\GameNight\Contract\NightStore` par `Tilttek\GameNight\Store\InMemoryNightStore` pour un test de `GameNights`
seul ; les pages ont aussi besoin de `NightCatalog`, que `DbalNightStore` implémente.

La première chose à vérifier dans une application est son `NightAccess` : un visiteur reçoit `null` de `member()`, deux
comptes ne partagent jamais un identifiant, et `plans()` et `manages()` répondent non à un membre sans le rôle.

Vérifiez ensuite son `MemberDirectory`, dont `names()` ne donne jamais une adresse courriel, ni le nom d'un membre qui
a bloqué la personne qui lit ou qu'elle a bloqué, et son `ShelfReader`, qui ne donne jamais un jeu d'une collection
privée.

Un écouteur qui lance une exception n'arrête pas une page : un test d'écouteur regarde ce qu'il a fait, ou le journal.
