# tilttek/looking-for-group-bundle

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/looking-for-group-bundle/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/looking-for-group-bundle)

**Looking for group in a Symfony application: posts and searches of tables on top of matchmaking-bundle, with their details and application messages kept in Doctrine DBAL tables.**

tilttek/looking-for-group-bundle brings `tilttek/looking-for-group` to a Symfony application as one use of
`phil/matchmaking-bundle`: a game master posts a table with open seats, players post that they look for one, and each
finds the other by game system, language, place and week. The library alone holds the values, for an application
without Symfony.

- **Posting and searching.** `LookingForGroup` keeps a listing's criteria and its details together, refuses a system
  the application does not know, and ranks the posts found by the minutes of the week shared, reading the details of
  all of them at once.
- **Tables and campaigns.** Safety tools recommended or required by the site, the first steps of a newcomer and the
  reverse request, table templates, the campaign directory and applications with a message.
- **Doctrine DBAL.** The "doctrine" store keeps the details, the messages and who wrote them in three tables added to
  the schema of the migrations, keys compared byte by byte; a listing and its details are written in one transaction.
- **Privacy.** A message goes when its application is over, or after a retention; with `phil/privacy-bundle`, what a
  member wrote is exported and erased.
- **Matchmaking underneath.** Responding, accepting, introductions with mutual consent, minors only with a guardian,
  blocks and expiry are those of `phil/matchmaking-bundle`, unchanged.

## Status

| Part | State |
|---|---|
| `TilttekLookingForGroupBundle` and its configuration `tilttek_looking_for_group` | Implemented and tested |
| `Application\LookingForGroup`, `Domain\TableSearch`, `Domain\TableMatches`, `Domain\TableMatch` and `Domain\OnboardingAnswers` | Implemented and tested |
| The "doctrine" store: `DbalTableDetails`, `DbalApplicationMessages`, `DbalRecordLedger`, `DbalUnitOfWork`, `LookingForGroupTables` and the schema listener | Implemented and tested |
| A fuzz target on what a search form hands the bundle, and benchmarks of a search and of a purge | Implemented and tested |
| `Application\PostRecords`, the purge command, and the export and erasure through `phil/privacy-bundle` | Implemented and tested |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements, installing and the services the application gives. |
| [Configuration](doc/configuration.md) | Every option, with an example. |
| [Looking for group](doc/looking-for-group.md) | Posting, searching and ranking by weeks. |
| [Tables and campaigns](doc/tables-and-campaigns.md) | Safety tools, first steps and the reverse request, templates, the campaign directory and applications. |
| [Privacy and retention](doc/privacy.md) | How long a message is kept, deleting a post, the purge, export and erasure. |
| [Extension points](doc/extension-points.md) | The services to replace, and when they are stable. |
| [Testing](doc/testing.md) | The bundle's tests, its fuzz target and its benchmark. |
| [Reference](doc/reference.md) | Every class and service of the bundle. |

## Quick start

```php
// config/bundles.php
Phil\MatchmakingBundle\PhilMatchmakingBundle::class => ['all' => true],
Tilttek\LookingForGroupBundle\TilttekLookingForGroupBundle::class => ['all' => true],
```

```yaml
# config/packages/phil_matchmaking.yaml, for one transaction over the tables of both bundles
phil_matchmaking:
    store: doctrine
```

```php
use Phil\MatchmakingBundle\Domain\PlacePreference;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroupBundle\Application\LookingForGroup;
use Tilttek\LookingForGroupBundle\Domain\TableSearch;

$found = $lookingForGroup->search($member, new TableSearch(
    PostKind::Table,
    PlacePreference::nearOrOnline('Montréal'),
    systems: ['srd-5.2'],
    languages: ['fr'],
    seats: Seats::of(2),
));
```

## Requirements

PHP 8.5 or later and Symfony 8.2 or later.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
