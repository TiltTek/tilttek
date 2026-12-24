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

| Key | Default | What it sets |
|---|---|---|
| `table_access` | `null` | The service, a `TableAccess`, that seats the current viewer at a table. Without it, nobody listens. |
| `repository` | `null` | The service, a `SoundboardRepository`, that holds the soundboards; `tables` is then ignored. |
| `source_base` | `/sounds/` | The path the file names are served under; an `https://` address or a path from the root is kept. |
| `source_urls` | `null` | The service, a `SourceUrls`, that gives the address of each source, in place of `source_base`. |
| `hub` | `Symfony\Component\Mercure\HubInterface` | The hub each cue is pushed to; `null`, or a service that does not exist, pushes nothing. |
| `hub_name` | `null` | The hub the authorization cookie is for, when the application has several. |
| `topic_prefix` | `urn:tilttek:soundboard:` | What comes before the reference of a table in its topic. |
| `layout` | `@TilttekSoundboard/layout.html.twig` | The template the two pages extend: it has a `title` and a `body` block, and loads the application's JavaScript, which the default does not. |
| `kit_subdirectory` | `null` | Where the recipes of the UX kit are, under the components directory. |
| `tables` | `{}` | The soundboard of each table, by the reference of the table. |

The keys of the tables, the sounds, the ambiences and the playlists are kept as written. A key of a sound, an ambience
or a playlist is 1 to 64 lowercase letters, digits and inner hyphens. The bounds are the library's: a short sound of
5.2 seconds and 512 KiB by default, 100 a board; 20 layers an ambience, each played again after 1 to 3 600 seconds;
200 tracks a playlist, fades of up to 30 seconds; and the bundle's: 50 ambiences and 50 playlists a table. A value out
of its bounds fails the compilation of the container, not a page.

The bundle adds the token of the remote control, `tilttek_soundboard_remote`, to the `stateless_token_ids` of the CSRF
protection of FrameworkBundle: the remote control needs no session.
