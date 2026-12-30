# tilttek/soundboard-bundle

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/soundboard-bundle/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/soundboard-bundle)

**The soundboard of a table in a Symfony application: a player in each browser, with its own volumes, and the game
master's remote control, live through Mercure.**

tilttek/soundboard-bundle is a Symfony bundle on `tilttek/soundboard`. Each listener at a table opens its player, joins
the table's sound with a click — browsers play nothing before one — and hears the cues of the remote control: a short
sound, an ambience whose layers come back after a random gap, a playlist with its fades, or silence. The volumes are
the listener's own, a master and one per channel, kept by their browser only. The game master starts the ambiences and
the music from the remote control; the players the board lets in play its short sounds from it too. Each press is
pushed to a private Mercure topic of the table, which only the listeners the application seats subscribe to; a hidden
sound reaches them without its name.

## Status

| Part | State |
|---|---|
| The soundboards of the configuration, or the application's repository of them | Implemented and tested |
| `SoundboardRemote`: who presses what, the cue each press pushes, hidden names kept from the players | Implemented and tested |
| The private topic of each table on a Mercure hub and the authorization of its listeners | Implemented and tested |
| The pages of the player and of the remote control, their routes and the stateless CSRF token of the remote control | Implemented and tested |
| `soundboard_player()`, `soundboard_remote()`, drawn with the PHIL UX kit, in English and French | Implemented and tested |
| The Stimulus controllers of the player and of the remote control | Implemented and tested |
| The audio files themselves | Outside this package: `phil/audio` can keep and measure them; the bundle does not plug into it yet |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements, registering the bundle, the routes, the hub and the recipes of the kit. |
| [Configuration](doc/configuration.md) | Every key, its default and what it sets. |
| [The player and the remote control](doc/player-and-remote.md) | The pages, the Twig functions, the cues, the Stimulus controllers and accessibility. |
| [Extension points](doc/extension-points.md) | Who sits at a table, where the soundboards and the files come from, templates and translations. |
| [Testing](doc/testing.md) | The bundle's tests, and how to test an application that uses it. |
| [Reference](doc/reference.md) | Every type and service of the bundle. |

## Quick start

```sh
composer require tilttek/soundboard-bundle symfony/mercure-bundle
composer require symfony/http-client
composer require --dev symfony/ux-toolkit
for recipe in card button; do
    php bin/console ux:install $recipe --kit=github.com/parler-haut-interagir-librement/ux-kit-bundle
done
```

```yaml
# config/packages/tilttek_soundboard.yaml
tilttek_soundboard:
    table_access: App\Table\TableMembers
    layout: base.html.twig   # a template of the application, which loads its JavaScript
    tables:
        'table:7':
            game_master: 'member:1'
            everyone: true
            effects:
                roar: { name: Dragon roars, source: roar.ogg, milliseconds: 3100, bytes: 210000, emoji: 🐉 }
            ambiences:
                forest: { name: Forest, loop: forest.ogg, layers: [{ source: crow.ogg, min_gap: 20, max_gap: 90 }] }

# config/routes/tilttek_soundboard.yaml
tilttek_soundboard:
    resource: '@TilttekSoundboardBundle/config/routes.php'
```

The player is then at `/soundboard/table:7`, and the remote control at `/soundboard/table:7/remote`; a page of the
application draws them with `{{ soundboard_player('table:7') }}` and `{{ soundboard_remote('table:7') }}`. The player
needs its Stimulus controller: see [Installation](doc/installation.md#the-stimulus-controllers).

## Requirements

PHP 8.5 or later, Symfony 8.2.2, `tilttek/soundboard`, `phil/ddd-bundle`, a Mercure hub for the live cues, and the Card
and Button recipes of the PHIL UX kit with Symfony UX for the pages.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
