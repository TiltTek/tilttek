# Printing

A batch is the sheets of one template printed together before the event.

```php
$batch = Batch::of($template, Copy::Player, ...$characters)
    ->sortedBy(Order::Player)
    ->groupedBy('faction')
    ->collatedIn('fr-CA')
    ->withAppendices(new PlotAppendix($plots))
    ->withBlanks();

$batch->held();                                            // the incomplete characters, not printed
$batch->groups();                                          // list<Group>: the envelopes
$batch->sheets();                                          // list<Sheet>: every sheet, envelope after envelope
```

A batch holds up to 5 000 characters, each once, all written against the same game and version as the batch: rebase
the others first. Each setting gives a new batch.

## Copies

| Copy | Prints |
|---|---|
| `Copy::Player` | The fields of `Visibility::Player`: the sheet handed to the player. |
| `Copy::Team` | Every field: the sheet the organisers keep. |

A sheet shows the sections that keep at least one line on its copy. A field without value is left out, or printed as a
blank line to fill by hand with `withBlanks()`.

## Incomplete sheets

A character with a required field without value is held back, and listed by `held()` in the order given.
`withIncomplete()` prints it too.

## Orders

| Order | Sorts by |
|---|---|
| `Order::Given` | The order the characters were given in. |
| `Order::Name` | The name of the character, in the collation of the batch. |
| `Order::Player` | The name of the player, in the collation of the batch; the characters not cast last. |
| `Order::Field` | The value of a field given by its key: a number, a text in the collation of the batch, or a choice in the order of its options; no value last. |

The names and texts follow the Unicode collation of a locale, through `Collator` of `ext-intl`: case ignored, accents
kept, so that "élan" comes before "envoy" and not after "zebra". `collatedIn('fr-CA')` takes the locale of the game, a
BCP 47 tag; the root collation, `und`, is the default. Equal keys keep the order given.

## Envelopes

`groupedBy()` takes the key of a choice field: one envelope per option, in the order of the options, then one for the
characters without value; an empty envelope is left out. `groupedBy(null)` prints one envelope.

## Assembled sheets

`withAppendices()` adds, after each sheet, what other sources hold for the character, in the order of the appendices:
an appendix implements `Contract\Appendix` and gives a list of `Insert` — a source, a title, a text for the player or
none yet, and notes for the team. `PlotAppendix` of tilttek/larp-plots gives the plots of the character as its handout
holds them: on the players' copy, only the plots finished and written for the player.

On the players' copy, the batch drops the team's notes of every insert, whatever the appendix gives. A batch takes 20
appendices at most, and a sheet 200 inserts; an insert holds a text and up to 10 notes of 100 000 characters each.

## The HTML fragment

`HtmlSheets::render()` writes the batch as one HTML fragment for a paged renderer, such as phil/paged-media:

- a cover per envelope when the batch is grouped, titled by its option, or by `Words::$others`;
- a `section.larp-sheet` per character, with its name, its player, and a `section.larp-sheet__section` per section,
  its fields in a `dl`;
- a long text in paragraphs, split at its blank lines, its line breaks kept; picks and lists bulleted; yes or no in
  the words of `Words`; a blank line as an empty `dd.larp-sheet__blank`;
- after the fields, a `section.larp-sheet__insert` per insert, its title in a `h2`, its text in paragraphs, each team
  note in an `aside.larp-sheet__note`.

Every text is escaped. `HtmlSheets::css()` gives the style sheet the fragment needs: a page per sheet and per cover, a
section kept whole when it fits, the title of an insert kept with what follows.
