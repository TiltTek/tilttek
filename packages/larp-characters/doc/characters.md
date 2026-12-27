# Characters

A character belongs to a template: an identifier, a name, the name of its player — or null while it is not cast —, and
the values of its fields.

```php
$aldric = $template->character('aldric', 'Aldric the Grey')
    ->with('faction', 'North')
    ->with('skills', ['Sword', 'Herbalism'])               // kept as ['Herbalism', 'Sword']
    ->withPlayer('Marie');

$aldric->value('faction');                                 // 'North'; null for a field without value
$aldric->values();                                         // the values set, in the order of the template
$aldric->without('skills');
```

- `with()` checks the value against its field and refuses it with `InvalidLarpCharacters`; a key the template does not
  declare throws `UnknownField`.
- Each `with…()` gives a new character: a character is immutable.

## Choices that require another

When the template has [requirements](templates.md), a character always meets them: `with()` refuses a choice without the
one it requires, and `with()` and `without()` refuse to change or take away a choice another one requires.
`withValues()` sets several values at once and checks the requirements only then, in whatever order they come:

```php
$mage = $character->withValues(['spells' => ['Fireball'], 'class' => 'Mage']);

$mage->with('class', 'Fighter');                           // InvalidLarpCharacters: Fireball requires Mage or Sorcerer
$mage->without('spells')->with('class', 'Fighter');
```

## Complete sheets

`missing()` lists the required fields without value, in the order of the template; `isComplete()` says there are none.
A batch prints only the complete sheets unless it is told otherwise.

## Moving to another version of a template

When the game changes its sheet, the characters move to the new version:

```php
$rebase = $aldric->rebasedOn($newer);

$rebase->character;                                        // the values the new template holds
$rebase->setAside;                                         // list<SetAside>: key, value, reason
$rebase->isLossless();                                     // nothing was set aside
```

A value is set aside when the new template no longer declares its field, or no longer holds it — an option removed, a
bound narrowed. A choice whose requirement is no longer met is set aside too, whole, and with it those that required it.
The reason is the message the field or the requirement gave. `SheetTemplate::rebase()` does the same from plain values,
and `CharacterCodec::rebase()` from a stored form of an older version. A template of another game is refused.
