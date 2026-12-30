# Configuration

```yaml
# config/packages/tilttek_random_character.yaml
tilttek_random_character:
    rules: ['%kernel.project_dir%/config/characters']
    systems: App\Rules\Systems
    tables_locale: fr
    character_taker: App\Characters\SheetTaker
    rate_limiter: limiter.random_character
    pages:
        enabled: true
        layout: base.html.twig
```

| Option | Default | What it does |
|---|---|---|
| `rules` | `config/characters`, when it exists | The files and the directories of the documents, `.yaml`, `.yml` and `.json`. Directories are read with their subdirectories. |
| `systems` | The service `Tilttek\RpgSystems\Systems` | The service of the systems whose attributes the rules fill. |
| `tables_locale` | `en` | The language of the generators that do not name theirs, as in `tilttek_generator.locale`: the page marks their texts with it. |
| `character_taker` | None | The service that [makes a sheet](extension-points.md#make-a-sheet) of a character. Without it, the page has no such button. |
| `rate_limiter` | None | The factory of a [rate limiter](pages.md#the-limit). |
| `pages.enabled` | `false` | Whether the pages answer. While it is `false`, their routes answer 404. |
| `pages.layout` | `base.html.twig` | The template the pages extend. |

The documents are written in the format of `tilttek/random-character`, which its [documentation][format] describes. Two
documents never share a key of rules.

They are read when the cache is warmed up, and kept there: deploy, or clear the cache, after a change. In debug, they are
read again as soon as a file changes. A document that cannot be read stops the warm-up and names its file; the
[command](commands.md) lists the problems of all of them.

With a `character_taker`, the bundle adds the token of its button, `tilttek_random_character`, to the
`stateless_token_ids` of the CSRF protection of FrameworkBundle: a character is shown without opening a session.

[format]: https://github.com/TiltTek/random-character/blob/main/doc/format.md
