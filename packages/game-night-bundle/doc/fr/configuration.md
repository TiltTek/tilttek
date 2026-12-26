<!-- phil-dev source-sha256=b4a81ef7f2bbd16bb15896b75010bf5f1136d50c119c55c0c3ccb9b9fa61e6bc -->
# Configuration

Chaque option, avec sa valeur par défaut :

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

| Option | Ce qu'elle dit |
|---|---|
| `entity_manager` | Le gestionnaire d'entités dont la connexion porte les tables ; le bundle y mappe ses entités. |
| `catalog_store` | Le service qui implémente `CatalogStore` de `tilttek/game-catalog` ; à null, l'application définit `Catalog` elle-même. |
| `night_access` | Le service qui implémente `NightAccess` ; à null, toutes les pages sont refusées. |
| `member_directory` | Le service qui implémente `MemberDirectory` ; à null, aucun membre n'est nommé, et qui prévoit une soirée l'anime. |
| `venues` | Les noms des lieux, par identifiant. |
| `venue_directory` | Le service qui implémente `VenueDirectory`, à la place de `venues`. |
| `game_index` | Le service qui implémente `GameIndex` ; à null, un jeu se trouve par son identifiant. |
| `club_library` | Le service qui implémente `ClubLibrary` ; à null, le club n'a aucun jeu. |
| `shelf_reader` | Le service qui implémente `ShelfReader` de `tilttek/game-night` ; à null, les membres n'apportent aucun jeu. |
| `play_journal` | Le service qui implémente `PlayJournal` de `tilttek/game-night` ; à null, aucune page ne note une partie jouée. |
| `layout` | Le gabarit que les pages étendent ; elles remplissent ses blocs `title` et `body`. |
| `kit_subdirectory` | Où sont les recettes du kit, sous le dossier des composants ; celui de `ux_toolkit` à null. |

## Les lieux

```yaml
# config/packages/tilttek_game_night.yaml
tilttek_game_night:
    venues:
        club: The club room
        cafe: The café on the corner
```

La clé est gardée avec la soirée : ne la changez pas, et ne retirez pas un lieu où des soirées ont eu lieu, sinon elles
affichent « Un lieu qui n'est plus dans la liste ». Un identifiant compte des lettres, des chiffres, `_`, `.`, `:` ou
`-`, et commence par une lettre. Les noms sont montrés tels quels, dans toutes les langues.

## Le catalogue

Avec `catalog_store`, le bundle définit le service `Tilttek\GameCatalog\Catalog` sur ce stockage. Une application dont
le catalogue a un observateur ou un résolveur de codes-barres omet l'option et définit le service elle-même.

## Le fuseau horaire

Les dates sont gardées en UTC. Un animateur les saisit et les membres les lisent dans le fuseau par défaut de PHP.
