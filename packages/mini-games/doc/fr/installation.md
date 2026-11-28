<!-- phil-dev source-sha256=7fdb11dd2d3304081704dc2cf3ca13dcfb6f619b47962cacfa62c27c1888ed37 -->
# Installation

## Prérequis

- PHP 8.5 ou une version plus récente.
- `tilttek/game-engine` 0.1, qui fait tourner les tables, garde leurs journaux et tire leur hasard.

## Installation

```sh
composer require tilttek/mini-games
```

## Câbler la bibliothèque

La bibliothèque n'a aucun service à configurer. Une application énumère ses mini-jeux, donne les mêmes jeux au `Tables`
du moteur avec le `DailySeedDisclosure` du même secret, et donne à `DailyGames` ce secret d'au moins 32 octets et, quand
elle classe ses joueurs, un puits de scores :

```php
$games = new MiniGames(new BullsAndCows(), new HigherOrLower(), new MyWordGame());
$seed = new DailySeed($secret);
$zone = new DateTimeZone('America/Toronto');
$tables = new Tables($games->games(), $logStore, $stateCache, $publisher, disclosure: new DailySeedDisclosure($seed, $zone));
$daily = new DailyGames($tables, $games, $seed, new LeaderboardScoreSink($activities));
```

La divulgation garde secret le germe d'une table quotidienne jusqu'à la fin de son jour, dans le fuseau horaire où les
jours sont comptés, pour tous les lecteurs de ces `Tables` — un point de terminaison qui montre les journaux des tables
terminées compris —, pas seulement pour `DailyGames::finishedLog()`. Avec `tilttek/game-engine-bundle`, l'application
l'enregistre comme le service `Tilttek\GameEngine\Contract\SeedDisclosure`.

Le secret est une valeur de la configuration de l'application, gardée comme tout autre secret : avec lui, n'importe qui
pourrait calculer les jeux des jours à venir. Le changer change chaque jeu à partir de la prochaine table ouverte.

`DailyGames` ne garde rien entre deux appels ; le `Tables` qu'il reçoit garde les états qu'il a lus, et son `reset()`
les libère entre deux requêtes d'un *worker*. Le magasin des journaux, le cache d'états et l'éditeur sont ceux de
`tilttek/game-engine`.

`Store\InMemoryScoreSink` sert aux tests : il garde ses scores dans l'objet, qu'un *worker* ne doit jamais partager
entre des requêtes.
