# Tilttek Cosplay Contest Bundle

[Français](README.fr.md)

**Costume contests in a Symfony application: entries and waitlist, a jury, the running order, a public vote by badge,
and the awards.**

tilttek/cosplay-contest-bundle brings `tilttek/cosplay-contest` to a Symfony application. The library holds the rules:
the divisions, the waitlist, the draw, the grid of the jury, the count and the awards. The bundle adds the tables, the
pages, the access and the requests about personal data. An application without Symfony uses the library alone.

- **Entries that never overbook.** The entries sent at the same second wait for one another; a full division makes a
  waitlist, and a withdrawal gives the place to the first one waiting.
- **A running order anyone can check.** Drawn from a seed, moved by hand, then published with its times.
- **A jury that stays independent.** Judges are named by division, never score their own entry, and never see the
  scores of the others.
- **One vote a badge.** The QR code of a badge opens the vote; the table never tells who voted for whom.
- **Photos by consent.** Each entry says what may be shown. For a minor, a guardian agrees and the organisers confirm it
  before any photo; only they read these agreements.
- **Works without JavaScript**, in English and in French; only the celebration of the awards uses some.

## Status

| Part | Status |
|---|---|
| The contests and their entries, on Doctrine | Implemented and tested |
| The pages of the contestants, the judges and the organisers | Implemented and tested |
| The public vote and the awards | Implemented and tested |
| The export and the erasure through `phil/privacy-bundle` | Implemented and tested |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | The requirements, the installation, the routes and the optional packages. |
| [Configuration](doc/configuration.md) | Every option, with an example. |
| [Pages](doc/pages.md) | Each page, who opens it and what it refuses. |
| [Database](doc/database.md) | The tables, the migrations and the writers at once. |
| [Privacy](doc/privacy.md) | What is kept of a member, its export and its erasure. |
| [Extension points](doc/extension-points.md) | The ports, the services and the events. |
| [Testing](doc/testing.md) | How an application tests its own services with the bundle. |

## Quick start

```php
// config/bundles.php
Phil\UxKitBundle\PhilUxKitBundle::class => ['all' => true],
Tilttek\CosplayContestBundle\TilttekCosplayContestBundle::class => ['all' => true],
```

```yaml
# config/packages/tilttek_cosplay_contest.yaml
tilttek_cosplay_contest:
    contest_access: App\Contest\Access
    contestant_directory: App\Contest\Members
    badge_reader: App\Contest\Badges
```

```yaml
# config/routes/tilttek_cosplay_contest.yaml
tilttek_cosplay_contest:
    resource: '@TilttekCosplayContestBundle/config/routes.php'
    prefix: /costume-contests
```

The pages use three recipes of `phil/ux-kit-bundle`: the [installation](doc/installation.md) tells how to add them.

Without `contest_access`, everybody is a visitor: the [extension points](doc/extension-points.md) show one.

## Requirements

PHP 8.5 or later, Symfony 8.2 or later, and Doctrine's ORM 3.8 or later.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contributing guide](CONTRIBUTING.md) and the [code of
conduct](CODE_OF_CONDUCT.md). Report a vulnerability in private, as the [security policy](SECURITY.md) explains, never
in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
