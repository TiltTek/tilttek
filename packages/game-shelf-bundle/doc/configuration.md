# Configuration

Every option, with its default value:

```yaml
# config/packages/tilttek_game_shelf.yaml
tilttek_game_shelf:
    entity_manager: default
    catalog_store: null
    shelf_access: null
    member_directory: null
    game_index: null
    import_kinds: [board, card, role-playing, miniatures, larp]
    layout: base.html.twig
```

| Option | What it says |
|---|---|
| `entity_manager` | The entity manager whose connection holds the tables; the bundle maps its entities on it. |
| `catalog_store` | The service implementing `CatalogStore` of `tilttek/game-catalog`; when null, the application defines `Catalog` itself, and no collection file is imported. |
| `shelf_access` | The service implementing `ShelfAccess`; when null, every page is refused. |
| `member_directory` | The service implementing `MemberDirectory`; when null, no member is named. |
| `game_index` | The service implementing `GameIndex`; when null, a game is found by its identifier. |
| `import_kinds` | The kinds of games an import takes; the others are counted and left out. |
| `layout` | The template the pages extend; they fill its blocks `title` and `body`. |

## The catalogue

With `catalog_store`, the bundle defines the service `Tilttek\GameCatalog\Catalog` on that store. `tilttek/game-night-bundle`
has the same option: give both the same service. An application whose catalogue has an observer or a barcode resolver leaves
the option out and defines the service itself; the pages of the import are then not found.
