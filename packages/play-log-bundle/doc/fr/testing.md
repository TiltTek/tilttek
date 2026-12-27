<!-- phil-dev source-sha256=885846a2ccab36336d4f12cfa400ec620cd1aa50101e469cedd3441a21ee3f14 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau ni serveur : les services sur une même base SQLite en
mémoire, le stockage soumis au même contrat que celui de la bibliothèque en mémoire, les formulaires et chaque option de
la configuration. Dans le monodépôt, Infection la tient à 100 % des mutants couverts, contrôleurs à part.

La suite fonctionnelle, sous `tests/Functional`, couvre les contrôleurs dans une petite application avec les recettes
de `phil/ux-kit-bundle` : chaque route pour un visiteur, un inconnu, un membre en attente, un autre qui a refusé, un
autre du groupe et la personne qui a noté la partie, les formulaires sans leur jeton ou faits à la main, et chaque page
en anglais et en français.

La suite d'intégration, sous `tests/Integration`, exécute le stockage depuis deux connexions sur MySQL et PostgreSQL :
donnez à `TILTTEK_PLAY_LOG_TEST_MYSQL_URL` et à `TILTTEK_PLAY_LOG_TEST_POSTGRESQL_URL` des bases qu'elle peut vider ;
sans elles, elle est sautée. MariaDB n'a pas de serveur dans cette suite : seule sa collation est testée.

## Tester vos services

Employez une base SQLite en mémoire : l'outil de schéma de l'ORM crée les trois tables. Sans l'ORM, remplacez l'alias
`Tilttek\PlayLog\Contract\PlayStore` par `Tilttek\PlayLog\Store\InMemoryPlayStore` pour un test de `PlayLog` seul ; les
pages ont aussi besoin de `PlayCatalog`, que `DbalPlayStore` implémente.

La première chose à vérifier dans une application est son `PlayerAccess` : un visiteur reçoit `null` de `member()`, deux
comptes ne partagent jamais un identifiant, et `groups()` omet un groupe que le membre a quitté.

Vérifiez ensuite son `PlayerDirectory` : `companions()` ne donne jamais un compte fermé, ni un compte qui a demandé à
ne pas être trouvé, et `names()` ne donne jamais une adresse courriel, ni le nom d'un membre qui a bloqué la personne
qui lit ou qu'elle a bloqué.

Un écouteur qui lance une exception n'arrête pas une page : un test d'écouteur regarde ce qu'il a fait, ou le journal.
