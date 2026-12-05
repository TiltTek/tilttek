# Character sheets

`CharacterSheet\SheetFiller` fills a new sheet of `tilttek/character-sheet` with a rolled character: its attribute
values as the attributes of the sheet, its name field as its name. The integration is optional: this package only
suggests `tilttek/character-sheet`, and an application that wants the class installs it.

```sh
composer require tilttek/character-sheet
```

## Filling a sheet

`SheetFiller` takes the `CharacterSheets` service of the application, which knows the sheet rules of each system.
`create()` creates the sheet of the character under the identifier and for the owner given:

```php
use Tilttek\RandomCharacter\CharacterSheet\SheetFiller;

$filler = new SheetFiller($sheets);                     // the CharacterSheets service of tilttek/character-sheet

$character = $roller->roll($rules);                     // stats str, dex and con, a field "name"
$sheet = $filler->create($character, 'sheet-1', 'member-1', level: 1, defaults: ['luck' => 0]);
$sheet->name;                                           // the name rolled
```

- **The system.** The sheet is of the system of the character; `CharacterSheets` throws `SheetNotFound` when it knows
  no sheet rules for it.
- **The attributes.** A sheet wants a value for each attribute of its system. The creation rules may fill only some:
  the others come from `defaults`, and a value the character has wins over its default. A missing attribute, one not
  of the system or a value beyond the bounds of the system throws `SheetRefused`, as `CharacterSheets::create()` does:
  the sheet enforces the bounds the character's hand edits skipped.
- **The name.** The name given wins. Without one, the text of the field `name` names the sheet; another field is given
  to the constructor: `new SheetFiller($sheets, 'title')`. A character without the field, or whose field is not a text
  — a list, a number, nothing —, throws `InvalidEdit`.
- **The level.** 1 unless given, within the highest level of the rules.

The sheet keeps nothing of the roll: the seed, the attributions and what was edited by hand stay with the
`RandomCharacter`, for the application to keep beside the sheet if it wants them. The other fields — a lineage, a
trait — are the application's to put where it wants, such as the fields of a campaign on the sheet.

`SheetFiller` keeps no state between calls: one instance serves every request.
