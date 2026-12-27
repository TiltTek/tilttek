<!-- phil-dev source-sha256=2af47a726273d1a1f48bfa246efe955c89d0aecbcb440b335e2e413dc6ba3ff1 -->
# Configuration

Chaque option, avec sa valeur par défaut :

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
```

| Option | Ce qu'elle dit |
|---|---|
| `entity_manager` | Le gestionnaire d'entités dont la connexion porte les tables ; le bundle y mappe ses entités. |
| `catalog_store` | Le service qui implémente `CatalogStore` de `tilttek/game-catalog` ; à null, l'application définit `Catalog` elle-même. |
| `player_access` | Le service qui implémente `PlayerAccess` ; à null, toutes les pages sont refusées. |
| `player_directory` | Le service qui implémente `PlayerDirectory` ; à null, aucun autre membre n'est nommé ni ne reçoit de place. |
| `game_index` | Le service qui implémente `GameIndex` ; à null, un jeu se trouve par son identifiant. |
| `player_consent` | Le service qui implémente `PlayerConsent` de `tilttek/play-log` ; à null, chaque membre confirme chaque place. |
| `layout` | Le gabarit que les pages étendent ; elles remplissent son bloc `body`. |

## Le catalogue

Avec `catalog_store`, le bundle définit le service `Tilttek\GameCatalog\Catalog` sur ce stockage. Une application dont
le catalogue a un observateur ou un résolveur de codes-barres omet l'option et définit le service elle-même.

## Le fuseau horaire

Les dates sont gardées en UTC. Un membre les saisit et les lit dans le fuseau par défaut de PHP, qui découpe aussi les
jours d'une période.
