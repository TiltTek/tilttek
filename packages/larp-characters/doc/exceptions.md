# Exceptions

Every exception of the library implements `Exception\LarpCharactersExceptionInterface`: catch it to catch them all.

| Exception | Extends | Raised when |
|---|---|---|
| `InvalidLarpCharacters` | `InvalidArgumentException` | A field, a section, a template, a character, a value, a batch or a stored form is out of its shape or its bounds. |
| `UnknownField` | `OutOfBoundsException` | A template, a character or a batch is asked for a field the template does not declare. |
| `NotResponsible` | `RuntimeException` | A care roster is asked by a member who does not hold its responsibility for the game; no note is read. |

## Messages

| Message | Cause |
|---|---|
| `Field "hit-points" holds a whole number from 1 to 10.` | A value out of the bounds of its field. |
| `Field "faction" holds one of its options.` | A choice that is not an option. |
| `Field "spells" holds "Fireball" only with one of these in field "class": Mage, Sorcerer.` | A choice without the one it requires. |
| `A requirement names the option "Ice", which field "spells" does not offer.` | A requirement out of step with the fields. |
| `The sheet template of "passes" has the field "title" twice.` | A key declared twice. |
| `The sheet template of "passes" declares no field "class".` | An unknown key. |
| `Character "aldric" is written against "passes" version 1, not version 2 of "passes": rebase it first.` | A batch of characters of another version. |
| `Field "killable" has no order: sort by a text, a number or a choice.` | A batch sorted by a field without order. |
| `sections[1].fields[0].type: one of text, long-text, number, choice, choices, yes-no, list.` | A stored form out of its shape, with its place. |
| `template: the character was written against another version than 2: rebase it.` | A character read with another version of its template. |
| `"chef" does not answer for safety at "passes": the care roster is not drawn.` | A care roster asked without its responsibility. |
| `The appendices add 200 inserts at most to the sheet of "aldric".` | Appendices that add too much to one sheet. |
| `history: A résumé shared with everyone names no team.` | A stored résumé whose consent does not hold together. |
