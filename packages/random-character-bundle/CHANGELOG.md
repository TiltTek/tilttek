# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/random-character-bundle` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.0-alpha.

### Added

- `TilttekRandomCharacterBundle` and its configuration `tilttek_random_character`: the documents of the creation rules,
  the systems, the service that makes the sheets, the rate limiter and the pages.
- `RulesCatalogue` as a service, read from the YAML and JSON documents when the cache is warmed up.
- `CharacterRoller` as a service, on the systems of the application, the generators of `tilttek/generator-bundle` and the
  dice of `tilttek/dice-bundle` when it is installed.
- The page that rolls a character and shows it at an address of its own, with its points left and its sources.
- The Twig component `TilttekRandomCharacter:Roll`, the button on any page.
- The port `CharacterTaker`, through which the application makes a character sheet; the token of its button is a
  stateless one, so that a character is shown without a session.
- `SheetFiller` as a service when `tilttek/character-sheet` is installed.
- The event `CharacterRolled`, through the event dispatcher.
- The command `tilttek:random-character:check`.
- The texts of the pages in English and in French.
