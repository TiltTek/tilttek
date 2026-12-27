<!-- phil-dev source-sha256=dcbefc79e147ecd880e6616f70264732d442ac17920ddcfd400ca986f8067358 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau ni serveur : les services sur une même base SQLite en
mémoire, le stockage soumis au même contrat que celui de la bibliothèque en mémoire, l'importation, les formulaires et
chaque option de la configuration. Dans le monodépôt, Infection la tient à 100 % des mutants couverts, contrôleurs à
part.

La suite fonctionnelle, sous `tests/Functional`, couvre les contrôleurs dans une petite application avec les recettes de
`phil/ux-kit-bundle` : chaque ludothèque pour un visiteur, un membre, un membre refusé et son propriétaire, les
formulaires sans leur jeton ou faits à la main, les fichiers hostiles, chaque retrait avec sa confirmation, et chaque
page en anglais et en français.

La suite d'intégration, sous `tests/Integration`, exécute le stockage depuis deux connexions sur MySQL et PostgreSQL :
donnez à `TILTTEK_GAME_SHELF_TEST_MYSQL_URL` et à `TILTTEK_GAME_SHELF_TEST_POSTGRESQL_URL` des bases qu'elle peut
vider ; sans elles, elle est sautée. MariaDB n'a pas de serveur dans cette suite : seule sa collation est testée.

## Tester vos services

Employez une base SQLite en mémoire : l'outil de schéma de l'ORM crée les quatre tables. Sans l'ORM, remplacez l'alias
`Tilttek\GameShelf\Contract\ShelfStore` par `Tilttek\GameShelf\Store\InMemoryShelfStore` pour un test de `GameShelves`
seul ; la page du partage, les soirées de jeux et l'effacement ont aussi besoin de `ShelfRegistry`, que `DbalShelfStore`
implémente.

La première chose à vérifier dans une application est son `ShelfAccess` : un visiteur reçoit `null` de `member()`, deux
comptes ne partagent jamais un identifiant, et `opens()` répond non à un membre bloqué et pour un compte fermé.

Vérifiez ensuite que son `MemberDirectory` ne donne jamais une adresse courriel ni un nom complet, puisqu'une ludothèque
peut être montrée à tout le monde, et que ses écouteurs lisent la visibilité d'une ludothèque avant d'en parler à un
autre membre.

Un écouteur qui lance une exception n'arrête pas une page : un test d'écouteur regarde ce qu'il a fait, ou le journal.
