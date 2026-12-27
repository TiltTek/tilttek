# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/larp-characters` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.0-alpha.

### Added

- `Requirement` and `SheetTemplate::withRequirements()`: an option of the sheet may ask for another one, such a spell
  for such a class. A character that does not meet a requirement is refused when it is written, and a move to another
  template sets the choice aside with its reason. `SheetTemplate::unmetBy()` gives the first requirement not met.
- `Character::withValues()` sets several values at once and checks the requirements only then, so that a class and its
  spells change together.
- The stored form of a template takes a `requirements` key, left out when there are none: the forms already kept read
  as before.

### Changed

- `Character::without()` refuses, with `InvalidLarpCharacters`, to take away a value another one requires; a template
  without requirements is not concerned.

## 0.1.0-alpha - 2026-12-18

### Added

- `Field`, `FieldType` and `Visibility`: a field a game declares, of seven types — one line of text, a long text, a
  whole number within a billion of zero, one choice, some choices, yes or no, a list of lines —, with a key of 1 to 64
  characters, a label of 1 to 200, texts of 1 to 100 000 characters, 1 to 100 options of 1 to 100 characters each
  once, lists of 1 to 500 lines; required or not, read by the player or by the team; immutable `required()`,
  `forTeam()`, `withVisibility()` and `withLabel()`; `accept()` checks a value and gives its canonical form, the picks
  in the order of the options.
- `Section` and `SheetTemplate`: 1 to 50 sections of at least one field, 300 fields at most, each key once, under the
  identifier of the game and a version from 1 to 1 000 000; `field()`, `has()`, `fields()`, `isSameAs()`,
  `character()` and `rebase()`.
- `Character`: an identifier, a name, the name of its player or null, the values checked as they are set; immutable
  `with()`, `without()`, `withName()` and `withPlayer()`; `value()`, `values()` in the order of the template,
  `missing()`, `isComplete()` and `rebasedOn()`.
- `Rebase` and `SetAside`: a character moved to another version of its template, the values the template refuses set
  aside with their reason; `isLossless()`.
- `Batch`, `Copy`, `Order`, `Group`, `Sheet`, `SheetSection` and `Line`: up to 5 000 sheets of one template, each
  character once; the players' copy or the team's; the incomplete sheets held back unless `withIncomplete()`; sorted as
  given, by name or by player, or by a text, a number or a choice, no value last, the names and texts in the Unicode
  collation of the locale of `collatedIn()` (`ext-intl`, case ignored, accents kept, `und` by default); in envelopes by
  a choice, in the order of its options, the characters without value last; blank lines with `withBlanks()`.
- `HtmlSheets` and `Words`: the batch as one escaped HTML fragment, a cover per envelope, the paragraphs and line
  breaks of a long text kept, the picks and lists bulleted; `css()` starts a page per sheet and per cover.
- `TemplateCodec` and `CharacterCodec`: the stored forms, version 1, every key exact, each type of field with its own
  keys, the place of each refusal named; a character read with its own version of the template, or rebased onto
  another one.
- `Contract\Appendix` and `Insert`: a sheet assembled from other sources, such as the plots of tilttek/larp-plots,
  with `Batch::withAppendices()` — up to 20 appendices and 200 inserts per sheet, a text and up to 10 team notes of
  100 000 characters each per insert —; the team's notes dropped from the players' copy whatever the appendix gives;
  `HtmlSheets` prints each insert after the fields, its team notes in an `aside`.
- `Responsibility`, `Stewards`, `CareNote`, `Contract\CareNotes`, `CareRoster` and `CareLine`: the diets for the
  kitchen and the safety notes for the safety team, by character name, drawn only for a steward who holds that
  responsibility, from the notes the site reads from phil/meal-planning and phil/participant-safety-info; the library
  never keeps them.
- `PlayHistory`, `PlayRecord`, `PlayRole`, `Sharing`, `Reader` and `PlayHistoryCodec`: a LARP résumé of up to 500
  games, read by nobody else until its owner consents — to the teams of 1 to 50 games, or to everyone —, the moment of
  the consent kept, taken back at once by `private()`; hidden records read by the owner only; the stored form refuses a
  consent that does not hold together.
- `Exception\LarpCharactersExceptionInterface`, `InvalidLarpCharacters`, `UnknownField` and `NotResponsible`.
- The fuzz targets `template`, `character` and `resume`, and the benchmark of 1 000 characters on 60 fields: read back,
  rebased, sorted and grouped, printed as HTML.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
