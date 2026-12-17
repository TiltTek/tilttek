# Sheet templates

Each game declares its sheet: sections, in the order they are printed, each holding fields. A template is identified
by the game and a version; changing the fields makes a new version, and the characters move to it as
[Characters](characters.md) explains.

## Fields

| Type | Built by | Value | Bounds |
|---|---|---|---|
| One line of text | `Field::text($key, $label, $maxLength = 200)` | `string`, one line, not blank | 1 to 100 000 characters |
| A long text | `Field::longText($key, $label, $maxLength = 10_000)` | `string`, several lines, not blank | 1 to 100 000 characters |
| A whole number | `Field::number($key, $label, $min = 0, $max = 1_000_000_000)` | `int` from `$min` to `$max` | within a billion of zero |
| One choice | `Field::choice($key, $label, $options)` | `string`, one of the options | 1 to 100 options |
| Some choices | `Field::choices($key, $label, $options)` | `list<string>`, each option once | 1 to 100 options |
| Yes or no | `Field::yesNo($key, $label)` | `bool` | — |
| A list of lines | `Field::list($key, $label, $maxItems = 20, $maxLength = 200)` | `list<string>`, lines not blank | 1 to 500 lines |

- A key is 1 to 64 ASCII letters, digits, `.`, `_` or `-`, from a letter or a digit; a label is one line of 1 to 200
  characters; an option one line of 1 to 100 characters, each once.
- A field is optional and read by the player unless `required()` or `forTeam()` says otherwise. `withVisibility()` and
  `withLabel()` change the rest; each gives a new field.
- `accept()` checks a value and gives its canonical form: the picks of a choice field come back in the order of the
  options. A value is never empty: a field without value is left out of the sheet.

## Sections and templates

```php
$template = SheetTemplate::of(
    'passes',                                              // the game
    2,                                                     // the version, 1 to 1 000 000
    Section::of('identity', 'Identity', Field::choice('faction', 'Faction', ['North', 'South'])->required()),
    Section::of('team', 'For the team', Field::longText('casting', 'Casting notes')->forTeam()),
);

$template->field('faction');                               // UnknownField for a key it does not declare
$template->fields();                                       // in the order they are printed
$template->isSameAs($other);                               // same game, same version
```

A template holds 1 to 50 sections, each with at least one field, and 300 fields at most; a section key and a field key
come once each. The sensitive data of a player — their diet, their health — has no field here: it stays in the
packages that encrypt it, and is joined to the character by its identifier.
