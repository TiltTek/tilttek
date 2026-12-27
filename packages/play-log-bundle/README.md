# Tilttek Play Log Bundle

[Français](README.fr.md)

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/play-log-bundle/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/play-log-bundle)

**A play log in a Symfony application: members log games with scores and winners, confirm the seats others give them,
and read their and their groups' statistics.**

tilttek/play-log-bundle brings `tilttek/play-log` to a Symfony application. The library holds the rules — the seats, the
confirmations, the refusals, the statistics — and `tilttek/game-catalog` the games; the bundle adds the tables, the
pages, the access and the requests about personal data. An application without Symfony uses the library alone.

- **What was played.** The game, its players, their scores, who won, and, when known, the date, the length, the group
  and the place. A play without a date stays without one.
- **Nobody named without a say.** A member somebody seats confirms their seat first. Until then only they and the
  member who logged the play read their name there; a seat declined becomes a guest's, and stays so until they lift the
  refusal.
- **Statistics never kept.** Plays, wins, time played, best scores, partners and h-index, computed for each reading,
  for a member or for a group.
- **Your files.** The plays go home as CSV or JSON.
- **Written once.** A form sent twice logs one play, and two corrections at once never mix.
- **Works without JavaScript**, in English and in French.

## Status

| Part | Status |
|---|---|
| The plays, their seats and the refusals, on Doctrine | Implemented and tested |
| The pages: logging, correcting, confirming, declining | Implemented and tested |
| The statistics of a member and of a group, and the files | Implemented and tested |
| The export and the erasure through `phil/privacy-bundle` | Implemented and tested |

The import of plays kept by another application is not there: it belongs to `tilttek/play-log`.

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | The requirements, the installation, the routes and the optional packages. |
| [Configuration](doc/configuration.md) | Every option, with an example. |
| [Screens](doc/screens.md) | Each page, who opens it and what it refuses. |
| [Database](doc/database.md) | The three tables, the migrations and the writers at once. |
| [Privacy](doc/privacy.md) | What is kept of a member, who reads it, its export and its erasure. |
| [Extension points](doc/extension-points.md) | The ports, the services, the events and the templates. |
| [Testing](doc/testing.md) | How an application tests its own services with the bundle. |
| [Reference](doc/reference.md) | The classes, the routes and the Twig function. |

## Quick start

```php
// config/bundles.php
Tilttek\PlayLogBundle\TilttekPlayLogBundle::class => ['all' => true],
```

```yaml
# config/packages/tilttek_play_log.yaml
tilttek_play_log:
    catalog_store: App\Game\DoctrineCatalogStore
    player_access: App\Play\PlayAccess
    player_directory: App\Play\Players
```

```yaml
# config/routes/tilttek_play_log.yaml
tilttek_play_log:
    resource: '@TilttekPlayLogBundle/config/routes.php'
    prefix: /plays
```

Every page is refused until `player_access` names a service: the [extension points](doc/extension-points.md) show one.

## Requirements

PHP 8.5 or later, Symfony 8.2 or later, and Doctrine's ORM 3.8 or later. The application keeps the games of
`tilttek/game-catalog` in a store of its own.

## Contributing

Contributions are welcome on the Tilttek monorepo: read the [contributing guide](CONTRIBUTING.md) and the [code of
conduct](CODE_OF_CONDUCT.md). Report a vulnerability in private, as the [security policy](SECURITY.md) explains, never
in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
