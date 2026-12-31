# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/random-character` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.3.0-alpha.

### Added

- `PointBuy` and the method `point-buy`: attribute values bought with a budget of points, a step at a time, from the
  total cost of each value. `spent()` and `left()` say what values cost and the points left, which a roll may leave.
- `Stats::$minimumTotal`, for the rolled methods: rolls whose sum is lower are all made again, up to 1,000 times.
- The fields `minimum-total`, `budget` and `costs` of the stats, in the documents of the format
  `tilttek-random-character/1`. The documents written before read as they did; version 0.2 refuses the new fields.

### Changed

- `StatMethod` has a fourth case, `PointBuy`: a `match` of an application on this enumeration needs it.
- Requires `tilttek/generator` 0.4, the minor version published on 2026-12-31, and no earlier one.

### Fixed

- A system with an attribute whose key is made of digits only, such as `1`, rolls a character instead of raising a
  `TypeError`, and `CharacterSheet\SheetFiller` keeps that key.

## 0.2.2-alpha - 2026-12-26

### Changed

- The development requirements name `phil/bench`, which runs the benchmarks.

### Security

- Requires `tilttek/rpg-systems` 0.2.0-alpha, its latest security release; earlier versions are no longer accepted.
- Requires `tilttek/dice` 0.4.0-alpha, its latest security release; earlier versions are no longer accepted.
- Requires `tilttek/generator` 0.3.0-alpha, its latest security release; earlier versions are no longer accepted.

## 0.2.1-alpha - 2026-12-22

### Security

- Requires `tilttek/generator` 0.2.6-alpha, its latest security release; earlier versions are no longer accepted.

## 0.2.0-alpha - 2026-12-08

### Security

- Requires `tilttek/rpg-systems` 0.1.1-alpha, which no longer accepts the versions of `phil/url` before its security
  fix; earlier versions are no longer accepted.

### Added

- `CharacterSheet\SheetFiller`, an optional integration with `tilttek/character-sheet`, now suggested and required in
  development: a new sheet of the character's system created with its attribute values, the defaults given for the
  attributes the creation rules do not fill, and the name given or the text of its name field.

## 0.1.1-alpha - 2026-12-01

### Security

- Requires `tilttek/generator` 0.2.4-alpha, which requires `twig/twig` 3.31.1 or later, whose sandbox checks the policy
  in more places; earlier versions are no longer accepted.

## 0.1.0-alpha - 2026-11-27

### Added

- `CreationRules`, `Stats`, `StatMethod`, `Field` and `FieldKind`: the creation rules of a system, with up to 32
  attributes filled by a roll each, a rolled array or a fixed array dealt at random, and up to 64 fields drawn from a
  generator of `tilttek/generator` or rolled with `tilttek/dice`, up to 16 values each, unique on demand.
- Generators named by the fields before: `names.{lineage}` and `names.{lineage.key}`, checked when the rules are built
  and when the character is rolled.
- `RulesCatalogue`: up to 1,000 rules, by key and by system.
- `CharacterRoller`: rules checked against the systems of `tilttek/rpg-systems` and the generators, every problem
  listed; characters rolled within the bounds of the system's attributes, from a seed given or drawn, each part from a
  seed of its own.
- `RandomCharacter`: the character with its seed, its attributions each once, and its edits marked by value.
- `Contract\CharacterObserver` and `Event\CharacterRolled`: each roll told by the keys of the rules and of the system.
- `Format\RulesReader` and `Format\Syntax`: the YAML and JSON documents of the format `tilttek-random-character/1`,
  every refusal at its place.
- Exceptions under one `RandomCharacterException` interface.
- The example `examples/lanterns.yaml` and its tables, a fuzz target of the reader and benchmarks of a roll.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
