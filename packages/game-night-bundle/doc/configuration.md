# Configuration

Every option, with its default value:

```yaml
# config/packages/tilttek_game_night.yaml
tilttek_game_night:
    entity_manager: default
    catalog_store: null
    night_access: null
    member_directory: null
    venues: {}
    venue_directory: null
    game_index: null
    club_library: null
    shelf_reader: null
    play_journal: null
    layout: base.html.twig
    kit_subdirectory: null
```

| Option | What it says |
|---|---|
| `entity_manager` | The entity manager whose connection holds the tables; the bundle maps its entities on it. |
| `catalog_store` | The service implementing `CatalogStore` of `tilttek/game-catalog`; when null, the application defines `Catalog` itself. |
| `night_access` | The service implementing `NightAccess`; when null, every page is refused. |
| `member_directory` | The service implementing `MemberDirectory`; when null, no member is named, and who plans a night hosts it. |
| `venues` | The names of the venues, by identifier. |
| `venue_directory` | The service implementing `VenueDirectory`, in place of `venues`. |
| `game_index` | The service implementing `GameIndex`; when null, a game is found by its identifier. |
| `club_library` | The service implementing `ClubLibrary`; when null, the club keeps no game. |
| `shelf_reader` | The service implementing `ShelfReader` of `tilttek/game-night`; when null, the members bring no game. |
| `play_journal` | The service implementing `PlayJournal` of `tilttek/game-night`; when null, no page logs a game played. |
| `layout` | The template the pages extend; they fill its blocks `title` and `body`. |
| `kit_subdirectory` | Where the recipes of the kit are, under the components directory; that of `ux_toolkit` when null. |

## The venues

```yaml
# config/packages/tilttek_game_night.yaml
tilttek_game_night:
    venues:
        club: The club room
        cafe: The café on the corner
```

The key is kept with the night: do not change it, nor remove a venue where nights were held, or they show "A place no
longer listed". An identifier has letters, digits, `_`, `.`, `:` or `-`, and starts with a letter. The names are shown
as they are, in every language.

## The catalogue

With `catalog_store`, the bundle defines the service `Tilttek\GameCatalog\Catalog` on that store. An application whose
catalogue has an observer or a barcode resolver leaves the option out and defines the service itself.

## The time zone

The dates are kept in UTC. A host types them and the members read them in the default time zone of PHP.
