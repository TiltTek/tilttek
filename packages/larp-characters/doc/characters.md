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
bound narrowed. The reason is the message the field gave. `SheetTemplate::rebase()` does the same from plain values,
and `CharacterCodec::rebase()` from a stored form of an older version. A template of another game is refused.
