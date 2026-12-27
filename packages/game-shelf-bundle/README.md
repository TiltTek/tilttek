# Tilttek Game Shelf Bundle

[Français](README.fr.md)

**Game shelves in a Symfony application: members list the games they own, trade and wish, import their collection and
choose who sees it.**

tilttek/game-shelf-bundle brings `tilttek/game-shelf` to a Symfony application. The library holds the rules — the copies
and their statuses, the wishes and their order, the notes, the import — and `tilttek/game-catalog` the games; the bundle
adds the tables, the pages, the access and the requests about personal data. An application without Symfony uses the
library alone.

- **One line per box.** Two editions of a game are two copies: one kept, the other for trade.
- **A wishlist in the member's own order**, by level first, moved up and down with two buttons.
- **Private until the member says so.** The shelf and the wishlist are each shown to nobody, to the signed-in members or
  to anyone. The location of a box and the notes are never shown.
- **Game nights apart.** Showing one's games at a night is a choice of its own: a private shelf can be of use there, and
  a public one can stay out of it.
- **A collection brought in one file**, exported from BoardGameGeek or RPGGeek. A file read in part never marks a game
  as given away.
- **What a member keeps, they can take**: their copies, their wishes and their notes in CSV.
- **Works without JavaScript**, in English and in French.

## Status

| Part | Status |
|---|---|
| The shelves, their copies, their wishes and their notes, on Doctrine | Implemented and tested |
| The pages of a member: copies, wishlist, notes, sharing | Implemented and tested |
| The import of a collection file and the CSV files | Implemented and tested |
| The shelf of another member | Implemented and tested |
| The games given to `tilttek/game-night` | Implemented and tested |
| The export and the erasure through `phil/privacy-bundle` | Implemented and tested |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | The requirements, the installation, the routes and the optional packages. |
| [Configuration](doc/configuration.md) | Every option, with an example. |
| [Screens](doc/screens.md) | Each page, who opens it and what it refuses. |
| [Import and export](doc/import-export.md) | The collection file, its synchronization and the CSV files. |
| [Database](doc/database.md) | The four tables, the migrations and the writers at once. |
| [Privacy](doc/privacy.md) | What is kept of a member, who reads it, its export and its erasure. |
| [Extension points](doc/extension-points.md) | The ports, the services, the events, the game nights and the templates. |
| [Testing](doc/testing.md) | How an application tests its own services with the bundle. |
| [Reference](doc/reference.md) | The classes and the routes. |

## Quick start

```php
// config/bundles.php
Phil\UxKitBundle\PhilUxKitBundle::class => ['all' => true],
Tilttek\GameShelfBundle\TilttekGameShelfBundle::class => ['all' => true],
```

```yaml
# config/packages/tilttek_game_shelf.yaml
tilttek_game_shelf:
    catalog_store: App\Game\DoctrineCatalogStore
    shelf_access: App\Shelf\Access
    member_directory: App\Shelf\Members
```

```yaml
# config/routes/tilttek_game_shelf.yaml
tilttek_game_shelf:
    resource: '@TilttekGameShelfBundle/config/routes.php'
    prefix: /game-shelf
```

Every page is refused until `shelf_access` names a service: the [extension points](doc/extension-points.md) show one.

## Requirements

PHP 8.5 or later, Symfony 8.2 or later, and Doctrine's ORM 3.8 or later. The application keeps the games of
`tilttek/game-catalog` in a store of its own.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contributing guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability in private, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
