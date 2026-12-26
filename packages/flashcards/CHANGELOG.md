# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/flashcards` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.1.3-alpha.

### Changed

- Accepts `tilttek/rules-lookup` 0.2, the minor version its main branch opens, as well as 0.1.

## Unreleased

The next version is 0.1.2-alpha.

### Security

- Requires `tilttek/rpg-systems` 0.2.0-alpha, its latest security release; earlier versions are no longer accepted.
- Requires `tilttek/reference-tables` 0.2.1-alpha, its latest security release; earlier versions are no longer accepted.
- Requires `tilttek/rules-lookup` 0.1.2-alpha, its latest security release; earlier versions are no longer accepted.

## 0.1.1-alpha - 2026-12-22

### Changed

- Requires `tilttek/reference-tables` 0.2, the minor version published on 2026-12-18, and no earlier one.

## 0.1.0-alpha - 2026-12-08

### Added

- `Flashcard` and `CardKind`: a card identified by where it comes from, in 1 to 255 bytes, a letter first; its front
  and back by locale through the `Translations` of `tilttek/rpg-systems`, never empty; the source and licence of its
  material, a category, a system and a page; `custom()` for a card of the application.
- `Flashcard::reversed()` and `Direction`: a card asked the other way, identified with `~reverse`, each with a schedule
  of its own; forward, reverse or both from a source of cards.
- `Flashcard::fingerprint()`: a digest of both faces in every locale, whatever their order.
- `CardsFromRules`: a card from each rule of `tilttek/rules-lookup` that has a text, and from the terms, attributes and
  named rolls of a system of `tilttek/rpg-systems`, optionally of one category.
- `CardsFromTables`: a card from each row of a reference table of `tilttek/reference-tables`, the table and the row on
  the front — named by a label column, its key or its range —, the cell of one column on the back.
- `Deck`: up to 10 000 cards learned together, each identifier once, in order, with their categories, their sources
  each once and their fingerprints; `with()` and `without()` give another deck.
- `DeckChanges`: the cards added, changed and removed since the fingerprints were kept.
- `Study`, `StudySession` and `StudyItem`: the session of a deck on the schedules of `phil/spaced-repetition` —
  learning cards, due reviews the most likely forgotten first, new cards in the deck's order, each within a limit —,
  with the counts of due and unseen cards; the answer to a card, the wait of each answer, a card answered outside a
  session, the schedules of changed cards back to new; no state kept between calls.
- `AnswerCheck` and `Verdict`: a typed answer compared with the back without regard to case, accents, punctuation or
  spaces; a slip of a few letters close, a wrong number wrong; Good, Hard or Again offered; 200 characters compared
  letter by letter at most.
- The exceptions `InvalidFlashcard`, `UnknownFlashcard` and `StudyRefused`, under `FlashcardsExceptionInterface`.
- A fuzz target of the answer check, and a benchmark of a session, of the changes and of a typed answer.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
