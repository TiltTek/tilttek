# Configuration

Every option, with its default value:

```yaml
# config/packages/tilttek_play_log.yaml
tilttek_play_log:
    entity_manager: default
    catalog_store: null
    player_access: null
    player_directory: null
    game_index: null
    player_consent: null
    layout: base.html.twig
    kit_subdirectory: null
```

| Option | What it says |
|---|---|
| `entity_manager` | The entity manager whose connection holds the tables; the bundle maps its entities on it. |
| `catalog_store` | The service implementing `CatalogStore` of `tilttek/game-catalog`; when null, the application defines `Catalog` itself. |
| `player_access` | The service implementing `PlayerAccess`; when null, every page is refused. |
| `player_directory` | The service implementing `PlayerDirectory`; when null, no other member is named nor seated. |
| `game_index` | The service implementing `GameIndex`; when null, a game is found by its identifier. |
| `player_consent` | The service implementing `PlayerConsent` of `tilttek/play-log`; when null, every member confirms each seat. |
| `layout` | The template the pages extend; they fill its block `body`. |
| `kit_subdirectory` | Where the recipes of the kit are, under the components directory; that of `ux_toolkit` when null. |

## The catalogue

With `catalog_store`, the bundle defines the service `Tilttek\GameCatalog\Catalog` on that store. An application whose
catalogue has an observer or a barcode resolver leaves the option out and defines the service itself.

## The time zone

The dates are kept in UTC. A member types and reads them in the default time zone of PHP, which also cuts the days of a
period.
