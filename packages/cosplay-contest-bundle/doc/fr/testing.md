<!-- phil-dev source-sha256=22e53d59911a6410b16ffd9ad066a817d11ab332b9deaeeef451a458cacb25ca -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, dans `tests/Unit`, essaie les services sur une base SQLite en mémoire, sans noyau. Dans le monodépôt,
Infection la tient à 100 % des mutants couverts.

La suite fonctionnelle, dans `tests/Functional`, ouvre chaque page dans une petite application, en français et en
anglais : pour un visiteur, un membre, un juge et l'équipe, de l'inscription aux prix, avec des formulaires coupés ou
faits à la main.

La suite d'intégration, dans `tests/Integration`, essaie les tables sur MySQL et PostgreSQL, avec plusieurs requêtes au
même instant pour la dernière place et pour le vote d'un même badge. Réglez `TILTTEK_COSPLAY_CONTEST_TEST_MYSQL_URL` et
`TILTTEK_COSPLAY_CONTEST_TEST_POSTGRESQL_URL` vers des bases qu'elle peut vider ; sans elles, elle est sautée. MariaDB
n'a pas de serveur dans cette suite : seule sa collation est essayée.

## Tester vos services

Employez une base SQLite en mémoire : l'outil de schéma de l'ORM fait les tables.

- `ContestAccess` : un visiteur reçoit `null` de `member()`, deux comptes ne partagent jamais un identifiant, et
  `organizes()` refuse un membre qui n'organise qu'un autre concours.
- `ContestantDirectory` : `companions()` laisse de côté un compte fermé et qui n'a pas accepté d'être trouvé ;
  `names()` ne donne jamais une adresse courriel.
- `BadgeReader` : un code modifié donne `null`, et deux codes d'un même badge donnent le même identifiant.
- `MusicLibrary` : deux fichiers ne partagent jamais une référence, et `forget()` accepte un fichier déjà parti.
