# tilttek/larp-characters

[![OpenSSF
Scorecard](https://api.scorecard.dev/projects/github.com/TiltTek/larp-characters/badge)](https://scorecard.dev/viewer/?uri=github.com/TiltTek/larp-characters)

**LARP character sheets whose fields each game declares, assembled and printed in batches before the event.**

tilttek/larp-characters is a plain PHP library. Each LARP declares the sheet of its characters — its sections, its
fields, which ones are required, which ones only the team reads — rather than filling a fixed schema, as articy:draft
types its entities. The organisers fill the sheets, the library checks every value as it is set, and prints the whole
cast together the week before the event: the players' copy or the team's, in envelopes by faction, the incomplete
sheets held back.

- **Fields declared by the game**: one line of text, a long text, a whole number between two bounds, one choice, some
  choices, yes or no, a list of lines; each required or not, read by the player or by the team only.
- **Values checked when they are set**: a value is never empty, a number stays within its bounds, a pick is one of the
  options, the picks are kept in the order of the options.
- **Choices that require another**: such a spell for such a class; a sheet that does not hold together is refused when
  it is written.
- **Complete sheets**: a sheet is complete when every required field has its value; the batch holds back the others
  unless it is told to print them.
- **New versions of a template**: a character moved to another version keeps the values the template holds and sets
  the others aside, with their reason, never dropped unseen.
- **Printed in batches**: the players' copy leaves out the team's fields; the sheets sorted by name, by player or by a
  field, in envelopes by a choice such as the faction, with blank lines to fill by hand if wished.
- **Sheets assembled from other sources**: the plots of tilttek/larp-plots, or any appendix, printed after each sheet;
  the team's notes never on the players' copy.
- **Names in the language of the game**: sorted in the Unicode collation of its locale, case ignored, accents kept.
- **Diets and safety for the stewards only**: the kitchen reads the diets, the safety team the safety notes, by
  character name; nobody else reads either, and the library never keeps them.
- **Consented LARP résumés**: the games a player played, ran or played a non-player character in, read by nobody else
  until they consent, then by the teams they name or by everyone; hidden records stay theirs.
- **Plain HTML for a paged renderer**: one escaped fragment, a page per sheet by its style sheet, for
  phil/paged-media or any HTML-to-PDF tool.
- **Checked stored forms**: versioned, every key checked, the place of each refusal named; fuzzed.
- **Worker-safe**: immutable values, stateless services.

## Status

| Part | State |
|---|---|
| `Field`, `FieldType`, `Visibility`: the fields a game declares | Implemented and tested |
| `Section`, `SheetTemplate`, `Requirement`: the sheet of a game | Implemented and tested |
| `Character`: the values of a character, checked; complete sheets | Implemented and tested |
| `Rebase`, `SetAside`: a character moved to another version of its template | Implemented and tested |
| `Batch`, `Copy`, `Order`, `Group`, `Sheet`, `SheetSection`, `Line`: printing in batches | Implemented and tested |
| `HtmlSheets`, `Words`: the HTML fragment and its style sheet | Implemented and tested |
| `TemplateCodec`, `CharacterCodec`: the stored forms | Implemented and tested, fuzzed |
| `Contract\Appendix`, `Insert`: sheets assembled from other sources | Implemented and tested |
| `Stewards`, `CareRoster`, `Contract\CareNotes`: diets and safety | Implemented and tested |
| `PlayHistory`, `PlayRecord`, `Reader`, `PlayHistoryCodec`: LARP résumés | Implemented and tested, fuzzed |
| The bundle: store, editing forms, PDF through phil/paged-media | Planned, in `larp-characters-bundle` |

## Documentation

| Document | What it covers |
|---|---|
| [Installation](doc/installation.md) | Requirements, installing and wiring. |
| [Sheet templates](doc/templates.md) | Fields, their types and bounds, sections and templates. |
| [Characters](doc/characters.md) | Values, complete sheets, and moving to another version of a template. |
| [Printing](doc/printing.md) | Batches, copies, orders, envelopes, blank lines and the HTML fragment. |
| [Diets and safety](doc/care.md) | The care roster of the kitchen and the safety team, and where its notes come from. |
| [LARP résumés](doc/resumes.md) | The games of a player, and the consent to share them. |
| [The stored forms](doc/storage.md) | The plain values a template, a character and a résumé are kept in, and how they are checked. |
| [Extension points](doc/extension-points.md) | What an application may replace or add, and what is stable. |
| [Exceptions](doc/exceptions.md) | The exceptions and their messages. |
| [Testing](doc/testing.md) | The tests, the fuzz targets and the benchmark. |
| [Reference](doc/reference.md) | Every public type, with its role. |

## Quick start

```sh
composer require tilttek/larp-characters
```

```php
use Tilttek\LarpCharacters\Batch;
use Tilttek\LarpCharacters\Copy;
use Tilttek\LarpCharacters\Field;
use Tilttek\LarpCharacters\HtmlSheets;
use Tilttek\LarpCharacters\Order;
use Tilttek\LarpCharacters\Section;
use Tilttek\LarpCharacters\SheetTemplate;

$template = SheetTemplate::of(
    'passes',
    1,
    Section::of(
        'identity',
        'Identity',
        Field::choice('faction', 'Faction', ['North', 'South'])->required(),
        Field::number('hit-points', 'Hit points', 1, 10)->required(),
    ),
    Section::of('story', 'Story', Field::longText('background', 'Background'), Field::longText('secret', 'Secret')->forTeam()),
);

$aldric = $template->character('aldric', 'Aldric the Grey', 'Marie')
    ->with('faction', 'North')
    ->with('hit-points', 3)
    ->with('secret', 'He sold the pass.');

$batch = Batch::of($template, Copy::Player, $aldric /* , ...the whole cast */)
    ->sortedBy(Order::Name)
    ->groupedBy('faction');

$batch->held();                                   // the incomplete sheets, not printed
$html = new HtmlSheets()->render($batch);         // one page per sheet, without the secret
```

## Requirements

PHP 8.5 or later with `ext-intl` and `ext-mbstring`.

## Contributing

Contributions are welcome on the PHIL monorepo: read the [contribution guide](CONTRIBUTING.md) and the
[code of conduct](CODE_OF_CONDUCT.md). Report a vulnerability privately, as the [security policy](SECURITY.md)
explains, never in a public issue.

## License

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE).
