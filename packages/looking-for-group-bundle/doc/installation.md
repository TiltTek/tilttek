# Installation

```sh
composer require tilttek/looking-for-group-bundle
```

Then register the bundle in `config/bundles.php`, after `phil/matchmaking-bundle`, whose `Matchmaking` service it
posts and searches through:

```php
Phil\MatchmakingBundle\PhilMatchmakingBundle::class => ['all' => true],
Tilttek\LookingForGroupBundle\TilttekLookingForGroupBundle::class => ['all' => true],
```

The package needs PHP 8.5 or later and Symfony 8.2 or later. The "doctrine" store, the default, needs a Doctrine DBAL connection;
with `doctrine/orm` installed, its tables join the schema the migrations compare.

## The services the application gives

| Service | Why |
|---|---|
| `Tilttek\RpgSystems\Systems` | The systems a post may name. |
| `Psr\Clock\ClockInterface` | The moment of a search, whose week the time zones are compared on. |
| `TableDetailsStore` and `ApplicationMessages` of `Tilttek\LookingForGroup\Contract`, and `Tilttek\LookingForGroupBundle\Domain\Contract\RecordLedger` | With the "service" store only: [Extension points](extension-points.md) says what they implement. |

Schedule `tilttek:looking-for-group:purge` once a day: it deletes the messages past their retention, as
[Privacy and retention](privacy.md) explains.

Give the posts a kind of listing of their own in `phil_matchmaking`, so that no other search for partners finds them.
