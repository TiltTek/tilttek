<!-- phil-dev source-sha256=09d98c6507b4e3710bd98ad92549a21e24215c0d9ecbd1dd49328d060979767d -->
# Installation

```sh
composer require tilttek/looking-for-group-bundle
```

Enregistrez ensuite le bundle dans `config/bundles.php`, après `phil/matchmaking-bundle`, par le service
`Matchmaking` duquel il annonce et cherche :

```php
Phil\MatchmakingBundle\PhilMatchmakingBundle::class => ['all' => true],
Tilttek\LookingForGroupBundle\TilttekLookingForGroupBundle::class => ['all' => true],
```

Le paquet exige PHP 8.5 ou une version plus récente, et Symfony 8.2 ou une version plus récente. Le magasin
« doctrine », celui par défaut, demande une connexion Doctrine DBAL ; avec `doctrine/orm` installé, ses tables
rejoignent le schéma que comparent les migrations.

## Les services que donne l'application

| Service | Pourquoi |
|---|---|
| `Tilttek\RpgSystems\Systems` | Les systèmes qu'une annonce peut nommer. |
| `Psr\Clock\ClockInterface` | Le moment d'une recherche, sur la semaine duquel les fuseaux sont comparés. |
| `TableDetailsStore` et `ApplicationMessages` de `Tilttek\LookingForGroup\Contract`, et `Tilttek\LookingForGroupBundle\Domain\Contract\RecordLedger` | Avec le magasin « service » seulement : [Points d'extension](extension-points.md) dit ce qu'ils implémentent. |

Planifiez `tilttek:looking-for-group:purge` une fois par jour : elle supprime les messages au-delà de leur conservation,
comme l'explique [Vie privée et conservation](privacy.md).

Donnez aux annonces un type d'annonce à elles dans `phil_matchmaking`, pour qu'aucune autre recherche de partenaires
ne les trouve.
