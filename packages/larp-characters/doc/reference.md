# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Field` | A field a game declares: key, label, type, bounds, required, visibility. |
| `FieldType` | Text, long text, number, choice, choices, yes or no, list. |
| `Visibility` | Read by the player, or by the team only. |
| `Section` | A titled part of a sheet and its fields. |
| `SheetTemplate` | The sheet of a game, at a version. |
| `Requirement` | An option of the sheet that asks for another one. |
| `Character` | A character of a game, its player and its values. |
| `Rebase` | A character moved to another version of its template. |
| `SetAside` | A value the other version no longer holds, and why. |
| `Batch` | The sheets printed together: copy, order, collation, envelopes, appendices, blank lines, incomplete sheets. |
| `Copy` | The players' copy or the team's. |
| `Order` | As given, by name, by player, by a field. |
| `Group` | An envelope: an option and its sheets. |
| `Sheet` | The sheet of one character as printed. |
| `SheetSection` | A section printed on a sheet, with its lines. |
| `Line` | A field printed on a sheet, with its value or blank. |
| `Contract\Appendix` | A source that adds inserts after each sheet of a batch, such as `PlotAppendix` of tilttek/larp-plots. |
| `Insert` | One part an appendix adds after a sheet: title, text, team notes. |
| `HtmlSheets` | A batch as one HTML fragment, and its style sheet. |
| `Words` | The words a printed sheet writes itself. |
| `TemplateCodec` | The stored form of a template. |
| `CharacterCodec` | The stored form of a character, read or rebased. |
| `Responsibility` | The kitchen or safety. |
| `Stewards` | The members of the team who answer for the kitchen or for safety. |
| `CareNote` | The diet and the safety note of the player of a character, read from the site. |
| `Contract\CareNotes` | Where the site finds the care note of the player of a character. |
| `CareRoster` | The diets or the safety notes by character name, for one steward. |
| `CareLine` | One character of a care roster, with its note. |
| `PlayHistory` | A LARP résumé and the consent to share it. |
| `PlayRecord` | One game of a résumé. |
| `PlayRole` | Player, non-player character, organiser. |
| `Sharing` | Nobody, the teams of the games named, everyone. |
| `Reader` | Who reads a résumé: its owner, the team of a game, anybody. |
| `PlayHistoryCodec` | The stored form of a résumé, with its consent. |
| `Exception\LarpCharactersExceptionInterface` | Every exception of the library. |
| `Exception\InvalidLarpCharacters` | A value out of its shape or bounds. |
| `Exception\UnknownField` | A field the template does not declare. |
| `Exception\NotResponsible` | A care roster asked by a member without its responsibility. |
