# Configuration

```yaml
# config/packages/tilttek_cosplay_contest.yaml
tilttek_cosplay_contest:
    entity_manager: default
    contest_access: App\Contest\Access
    contestant_directory: App\Contest\Members
    badge_reader: App\Contest\Badges
    music_library: App\Contest\Music
    vote_secret: '%kernel.secret%'
    layout: base.html.twig
    kit_subdirectory: ~
```

| Option | Default | What it does |
|---|---|---|
| `entity_manager` | `default` | The entity manager whose connection holds the tables. |
| `contest_access` | none | Who the viewer is and what they run. Without it, everybody is a visitor. |
| `contestant_directory` | none | The names, the companions and the judges. Without it, entries are solo and there is no judge. |
| `badge_reader` | none | The badges of the public vote. Without it, there is no public vote. |
| `music_library` | none | Where the music goes. Without it, the form asks for none. |
| `vote_secret` | `%kernel.secret%` | What the badges are hashed with. Do not change it during a vote: the badges could vote again. |
| `layout` | `base.html.twig` | The template the pages extend. |
| `kit_subdirectory` | that of `ux_toolkit` | Where the recipes of the kit are, under the components directory. |
