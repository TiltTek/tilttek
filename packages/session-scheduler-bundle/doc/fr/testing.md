<!-- phil-dev source-sha256=d4d751f146dfca3c602e86dfd9c04a03980b6580cd420db966770c577cfac93d -->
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
`phil/ux-kit-bundle` : chaque route pour un visiteur, un inconnu, un joueur, un remplaçant et un maître de jeu, les
formulaires sans leur jeton ou faits à la main, le fichier de calendrier, et chaque page en anglais et en français.

La suite d'intégration, sous `tests/Integration`, exécute le stockage et des changements faits en même temps depuis deux
connexions sur MySQL et PostgreSQL : donnez à `TILTTEK_SESSION_SCHEDULER_TEST_MYSQL_URL` et à
`TILTTEK_SESSION_SCHEDULER_TEST_POSTGRESQL_URL` des bases qu'elle peut vider ; sans elles, elle est sautée.

## Tester vos services

Employez une base SQLite en mémoire : l'outil de schéma de l'ORM crée les six tables. Remplacez le service `clock` par
un `Symfony\Component\Clock\MockClock` pour régler l'heure : une séance est passée, une absence tardive et un rappel dû
selon cette horloge.

La première chose à vérifier dans une application est son `SessionAccess` : un visiteur reçoit `null` de `member()`, et
deux comptes ne partagent jamais un identifiant. Vient ensuite son `CampaignDirectory` : `runBy()` ne donne rien à un
membre qui ne mène aucune campagne, et `members()` ne donne jamais les membres d'une autre campagne.

Puis son `ReminderSender` : il lance une exception quand le rappel n'est pas parti, et écrit l'heure dans le fuseau
horaire de `startsAt`.

Un écouteur qui lance une exception n'arrête pas une page : un test d'écouteur regarde ce qu'il a fait, ou le journal.
