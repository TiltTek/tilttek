# Tilttek Random Character Bundle

[Français](README.fr.md)

**A "roll me a character" button for Symfony: creation rules loaded and checked, characters shared by their seed.**

tilttek/random-character-bundle brings `tilttek/random-character` to a Symfony application. The library reads the
creation rules and rolls the characters. The bundle loads the rules of your files, connects them to your game systems
and your generators, and adds the button and the page of the character. An application without Symfony uses the library
alone.

- **A character has an address.** Opened again or shared, it gives the same character, as long as the rules and the
  tables stay the same.
- **Nothing is kept.** There is no table to make: a character becomes a sheet only in your application, when you say who
  may make one.
- **The rules are checked.** A command lists what is wrong in every document, before a player finds it.
- **The points left are told.** When values are bought with points, the page says how many no step could spend.
- **The sources are shown** with the character: the licence of a table often asks for it.
- **Works without JavaScript**, in English and in French.

## Status

| Part | State |
|---|---|
| The rules read from files and kept in the cache | Implemented and tested |
| The roller as a service, on the systems and the generators of the application | Implemented and tested |
| The page, the button and its Twig component | Implemented and tested |
| The sheet of a character, through the port `CharacterTaker` | Implemented and tested |
| The command that checks the rules | Implemented and tested |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | The requirements, the systems, the routes and the optional packages. |
| [Configuration](doc/configuration.md) | Every option, with an example. |
| [Pages](doc/pages.md) | The button, the address of a character, the labels, the limits and the refusals. |
| [Commands](doc/commands.md) | The check of the creation rules. |
| [Extension points](doc/extension-points.md) | The port, the services and the event. |
| [Testing](doc/testing.md) | The tests of the package, and those of your services. |

## Quick start

```yaml
# config/packages/tilttek_random_character.yaml
tilttek_random_character:
    rules: ['%kernel.project_dir%/config/characters']
    pages: { enabled: true }
```

```yaml
# config/routes/tilttek_random_character.yaml
tilttek_random_character:
    resource: '@TilttekRandomCharacterBundle/config/routes.php'
    prefix: /characters/random
```

```yaml
# config/characters/lanterns.yaml
format: tilttek-random-character/1
system: lanterns
rules:
  - key: lanterns.wanderer
    stats: { method: rolled-array, roll: 1d4+1, attributes: [grit, wits, glow] }
    fields:
      - { key: name, generator: lanterns.name }
```

The application gives the game systems as a service and the generators the rules draw from:
[Installation](doc/installation.md#the-game-systems) shows both, for these rules.

## Requirements

PHP 8.5 or later with the extensions `intl` and `mbstring`, and Symfony 8.2 or later.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contributing guide](CONTRIBUTING.md) and the [code of
conduct](CODE_OF_CONDUCT.md). Report a vulnerability in private, as the [security policy](SECURITY.md) explains, never in
a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
