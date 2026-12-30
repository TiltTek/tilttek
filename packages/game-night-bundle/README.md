# Tilttek Game Night Bundle

[Français](README.fr.md)

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/game-night-bundle/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/game-night-bundle)

**Game nights in a Symfony application: members sign up with a guest, wait for a place, choose a table and vote on the
games their hosts plan.**

tilttek/game-night-bundle brings `tilttek/game-night` to a Symfony application of a club or a store. The library holds
the rules — the places, the waiting list, the vote, the choice of a game — and `tilttek/game-catalog` the games; the
bundle adds the tables, the pages, the access and the requests about personal data. An application without Symfony uses
the library alone.

- **A place, alone or with a guest.** A sign-up holds its places when they are free, and waits in line otherwise. A
  place freed goes to the first in line, and an event says so.
- **Two sign-ups at once.** Both get an answer: a change made while the night changes is made again on what is there,
  after a short pause drawn at random.
- **Tables and games.** A host plans the tables, their game and who leads them; members sit where there is room.
- **A game that suits.** Suggestions for the players and the time there is, among the games of the club and those the
  members can bring, with the number of votes each opinion rests on.
- **A room that closes on time.** A host may say that the end cannot move, and keep minutes to set up and tidy up: the
  games that end in time come first, and those of unknown length are listed apart.
- **A vote nobody reads.** The pages show what each game received, never who voted for it.
- **Names for those who come.** Only the members who hold a place, and the hosts, read who else is coming.
- **The next night in one form.** A week later, with the same tables.
- **Works without JavaScript**, in English and in French.

## Status

| Part | Status |
|---|---|
| The nights, their tables, their sign-ups and their votes, on Doctrine | Implemented and tested |
| The pages of a member: signing up, sitting, voting | Implemented and tested |
| The pages of a host: planning, publishing, tables, cancelling | Implemented and tested |
| The suggestions, and the games sent to a play log | Implemented and tested |
| The export and the erasure through `phil/privacy-bundle` | Implemented and tested |

The date and the venue of a night do not change once it is planned: `tilttek/game-night` has no such change. Delete the
draft, or cancel the night and plan another one like it.

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | The requirements, the installation, the routes and the optional packages. |
| [Configuration](doc/configuration.md) | Every option, with an example. |
| [Screens](doc/screens.md) | Each page, who opens it and what it refuses. |
| [Database](doc/database.md) | The four tables, the migrations and the writers at once. |
| [Privacy](doc/privacy.md) | What is kept of a member, who reads it, its export and its erasure. |
| [Extension points](doc/extension-points.md) | The ports, the services, the events and the templates. |
| [Testing](doc/testing.md) | How an application tests its own services with the bundle. |
| [Reference](doc/reference.md) | The classes, the routes and the Twig function. |

## Quick start

```php
// config/bundles.php
Tilttek\GameNightBundle\TilttekGameNightBundle::class => ['all' => true],
```

```yaml
# config/packages/tilttek_game_night.yaml
tilttek_game_night:
    catalog_store: App\Game\DoctrineCatalogStore
    night_access: App\Night\Access
    member_directory: App\Night\Members
    venues:
        club: The club room
```

```yaml
# config/routes/tilttek_game_night.yaml
tilttek_game_night:
    resource: '@TilttekGameNightBundle/config/routes.php'
    prefix: /game-nights
```

Every page is refused until `night_access` names a service: the [extension points](doc/extension-points.md) show one.

## Requirements

PHP 8.5 or later, Symfony 8.2 or later, and Doctrine's ORM 3.8 or later. The application keeps the games of
`tilttek/game-catalog` in a store of its own.

## Contributing

Contributions are welcome on the Tilttek monorepo: read the [contributing guide](CONTRIBUTING.md) and the [code of
conduct](CODE_OF_CONDUCT.md). Report a vulnerability in private, as the [security policy](SECURITY.md) explains, never
in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
