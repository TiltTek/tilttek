<!-- phil-dev source-sha256=893da0483497708205127599ca1cbc24c5f5b6922690bb4dea0ea457344ff822 -->
# Configuration

```yaml
tilttek_soundboard:
    table_access: App\Table\TableMembers   # null: nobody listens
    repository: null                       # a SoundboardRepository in place of "tables"
    source_base: /sounds/                  # where the sources that are file names are served
    source_urls: null                      # a SourceUrls in place of "source_base"
    hub: Symfony\Component\Mercure\HubInterface
    hub_name: null                         # the hub of the authorization cookie, when there are several
    topic_prefix: 'urn:tilttek:soundboard:'
    layout: '@TilttekSoundboard/layout.html.twig'
    kit_subdirectory: null                 # the subdirectory of "ux_toolkit" when null
    tables:
        'table:7':
            game_master: 'member:1'        # required: the identifier the TableAccess gives the game master
            players: ['member:2']          # who may play the short sounds besides the game master
            everyone: false                # whether everyone at the table may
            limits: { milliseconds: 5200, bytes: 524288 }
            effects:
                roar:
                    name: Dragon roars
                    source: effects/roar.ogg
                    milliseconds: 3100     # as the application measured the file
                    bytes: 210000
                    volume: 80             # 0 to 100, never above the recording
                    emoji: 🐉
                    hidden: false          # whether the players hear it without seeing its name
            ambiences:
                forest:
                    name: Forest
                    loop: loops/forest.ogg
                    volume: 60
                    layers:
                        - { source: layers/crow.ogg, min_gap: 20, max_gap: 90, volume: 40 }
            playlists:
                tavern:
                    name: Tavern
                    mode: sequential       # sequential, shuffle, simultaneous or on-demand
                    tracks:
                        - { name: Jig, source: music/jig.ogg, volume: 70, fade_in: 1000, fade_out: 2000, hidden: false }
```

| Clé | Par défaut | Ce qu'elle règle |
|---|---|---|
| `table_access` | `null` | Le service, un `TableAccess`, qui assoit le spectateur courant à une table. Sans lui, personne n'écoute. |
| `repository` | `null` | Le service, un `SoundboardRepository`, qui garde les planches ; `tables` est alors ignoré. |
| `source_base` | `/sounds/` | Le chemin sous lequel les noms de fichiers sont servis ; une adresse `https://` ou un chemin depuis la racine est gardé. |
| `source_urls` | `null` | Le service, un `SourceUrls`, qui donne l'adresse de chaque source, à la place de `source_base`. |
| `hub` | `Symfony\Component\Mercure\HubInterface` | Le hub où chaque signal est poussé ; `null`, ou un service qui n'existe pas, ne pousse rien. |
| `hub_name` | `null` | Le hub du témoin d'autorisation, quand l'application en a plusieurs. |
| `topic_prefix` | `urn:tilttek:soundboard:` | Ce qui précède la référence d'une table dans son sujet. |
| `layout` | `@TilttekSoundboard/layout.html.twig` | Le gabarit que les deux pages étendent : il a un bloc `title` et un bloc `body`, et charge le JavaScript de l'application, ce que ne fait pas celui par défaut. |
| `kit_subdirectory` | `null` | Où sont les recettes du kit UX, sous le dossier des composants. |
| `tables` | `{}` | La planche de chaque table, par la référence de la table. |

Les clés des tables, des sons, des ambiances et des listes de lecture sont gardées telles qu'écrites. La clé d'un son,
d'une ambiance ou d'une liste compte de 1 à 64 lettres minuscules, chiffres et traits d'union intérieurs. Les bornes
sont celles de la bibliothèque : un son court de 5,2 secondes et 512 Kio par défaut, 100 par planche ; 20 couches par
ambiance, chacune rejouée après 1 à 3 600 secondes ; 200 pistes par liste, des fondus d'au plus 30 secondes ; et celles
du bundle : 50 ambiances et 50 listes par table. Une valeur hors de ses bornes fait échouer la compilation du
conteneur, pas une page.

Le bundle ajoute le jeton de la télécommande, `tilttek_soundboard_remote`, aux `stateless_token_ids` de la protection
CSRF de FrameworkBundle : la télécommande n'a pas besoin de session.
