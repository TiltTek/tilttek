# Installation

## Requirements

- PHP 8.5 or later.
- `tilttek/game-engine` 0.1, which runs the tables, keeps their logs and draws their chance.

## Installing

```sh
composer require tilttek/mini-games
```

## Wiring the library

The library has no service to configure. An application lists its mini-games, gives the same games to the engine's
`Tables` with the `DailySeedDisclosure` of the same secret, and gives `DailyGames` that secret of at least 32 bytes
and, when it ranks its players, a score sink:

```php
$games = new MiniGames(new BullsAndCows(), new HigherOrLower(), new MyWordGame());
$seed = new DailySeed($secret);
$zone = new DateTimeZone('America/Toronto');
$tables = new Tables($games->games(), $logStore, $stateCache, $publisher, disclosure: new DailySeedDisclosure($seed, $zone));
$daily = new DailyGames($tables, $games, $seed, new LeaderboardScoreSink($activities));
```

The disclosure keeps the seed of a daily table secret until its day is over, in the timezone the days are counted in,
for every reader of those `Tables` — an endpoint that shows the logs of finished tables included —, not only for
`DailyGames::finishedLog()`. With `tilttek/game-engine-bundle`, the application registers it as the service
`Tilttek\GameEngine\Contract\SeedDisclosure`.

The secret is a value of the application's configuration, kept like any other secret: with it, anyone could compute
the games of the days to come. Changing it changes every game from the next table opened on.

`DailyGames` keeps nothing between two calls; the `Tables` it is given keeps the states it read, and its `reset()` lets
them go between two requests of a worker. The store of the logs, the state cache and the publisher are those of
`tilttek/game-engine`.

`Store\InMemoryScoreSink` is for tests: it keeps its scores in the object, which a worker must never share between
requests.
