<!-- phil-dev source-sha256=44066cf0242728f9a41580a2734e4aa943a02e171546056bf28adda0ed8e73a4 -->
# Tests

## Les tests du paquet

```sh
composer install
vendor/bin/phpunit --no-configuration tests
```

La suite unitaire, sous `tests/Unit`, s'exécute sans noyau, sans base de données et sans réseau. Elle prend chaque
borne des valeurs à sa dernière valeur permise et à sa première refusée, fait le bilan d'une petite campagne sur toute
sa vie et sur un mois, compte une fois une séance donnée deux fois, lit chaque source jusqu'à sa borne, et garde la
chance d'un joueur à l'abri des autres. Dans le monodépôt, Infection maintient le paquet à 100 % des mutants couverts.

## Tester du code qui lit les statistiques

Remplissez un `Store\InMemoryCampaignSource` des séances, étapes et lancers du cas, chaque lancer avec le moment où il a
été fait, et passez-le à `CampaignStatistics`. Donnez des dates fixes : le bilan ne dépend d'aucune horloge.

## La cible de fuzz

`tests/Fuzz/summary.php` lit une séance ou un lancer dans chaque groupe de quatre octets de son entrée : un bilan ou
`InvalidCampaignStats`, jamais une autre erreur. Chaque séance compte une fois, tenue ou annulée ; aucun joueur ne vient
à plus de séances qu'il n'y en a eu ; les dés font le total des lancers donnés ; la présence garde son ordre ; la durée
moyenne reste dans les bornes d'une séance. `composer fuzz` la lance depuis le corpus sous `tests/Fuzz/corpus`.
