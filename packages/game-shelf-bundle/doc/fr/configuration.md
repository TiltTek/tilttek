<!-- phil-dev source-sha256=d6a794cd2c0ab5b27711c0fee2905f3a611fccf5dfcee7d05004e4c02537c33e -->
# Configuration

Chaque option, avec sa valeur par défaut :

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

| Option | Ce qu'elle dit |
|---|---|
| `entity_manager` | Le gestionnaire d'entités dont la connexion porte les tables ; le bundle y mappe ses entités. |
| `catalog_store` | Le service qui implémente `CatalogStore` de `tilttek/game-catalog` ; quand il est nul, l'application définit elle-même `Catalog`, et aucun fichier de collection ne s'importe. |
| `shelf_access` | Le service qui implémente `ShelfAccess` ; quand il est nul, toutes les pages sont refusées. |
| `member_directory` | Le service qui implémente `MemberDirectory` ; quand il est nul, aucun membre n'est nommé. |
| `game_index` | Le service qui implémente `GameIndex` ; quand il est nul, un jeu se trouve par son identifiant. |
| `import_kinds` | Les sortes de jeux qu'une importation prend ; les autres sont comptées et laissées de côté. |
| `layout` | Le gabarit que les pages étendent ; elles remplissent ses blocs `title` et `body`. |

## Le catalogue

Avec `catalog_store`, le bundle définit le service `Tilttek\GameCatalog\Catalog` sur ce stockage.
`tilttek/game-night-bundle` a la même option : donnez le même service aux deux. Une application dont le catalogue a un
observateur ou un résolveur de codes-barres laisse l'option de côté et définit elle-même le service ; les pages de
l'importation sont alors introuvables.
