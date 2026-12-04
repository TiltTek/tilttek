# Cards and decks

## A card

`Flashcard` is one card to learn:

| Property | What it holds |
|---|---|
| `id` | 1 to 255 bytes, a letter first, of ASCII letters, digits, `.`, `_`, `:`, `@`, `+`, `~`, `/` and `-`. |
| `kind` | `CardKind::Rule`, `CardKind::TableRow` or `CardKind::Custom`: where it was drawn from. |
| `front`, `back` | What it asks and what it answers, a `Translations` of `tilttek/rpg-systems`, never empty. |
| `provenance` | The source of the material, its licence and the attribution the licence asks for. |
| `category` | A key to group cards, `condition`, `equipment`, or null. |
| `system` | The key of the game system, `srd-5.2`, or null. |
| `page` | Where the material is printed, `p. 145`, 1 to 100 characters on one line, or null. |

`front($locale)` and `back($locale)` give the text a reader sees: the locale itself, then its language, then English,
then the first text held, as `Translations::in()` finds it. Every text of a face is UTF-8 without control characters,
4 000 characters at most, as `tilttek/rpg-systems` checks it.

The identifier is the identifier of the card's schedule in `phil/spaced-repetition`. It names where the card comes
from, so that a card drawn again from the same material keeps its schedule:

| Kind | Identifier |
|---|---|
| A rule | `rule/` and the rule's identifier: `rule/srd-5.2@5.2.1:condition.prone` |
| A table row | `table/`, the system or `-`, the table, the row's key or its range `min..max`, the column: `table/srd-5.2/armor/plate/ac`, `table/-/reaction/2..5/result` |
| A card of the application | `custom/` and its key: `custom/house.crit` |
| A reverse card | the forward card's identifier and `~reverse` |

`Flashcard::custom()` builds a card of the application from a key of 1 to 96 lowercase letters, digits, `_`, `-` or
single dots between them.

## Both ways

`reversed()` gives the same card asked the other way, front and back swapped, its identifier ending in `~reverse`; the
reverse of a reverse card is the forward card. `Direction` tells a source of cards which to give: `Forward` — the name,
then what it means —, `Reverse` — what it means, then the name to find —, or `Both`, the reverse card right after its
forward card. Each card has its own schedule: knowing what `Prone` means does not prove one finds the word.

## Cards drawn from rules

`CardsFromRules::cards()` gives a card from each rule of `tilttek/rules-lookup`: its title on the front, its text on
the back, its category, its system and its source kept. A rule without text teaches nothing and gives no card.

`CardsFromRules::fromSystem()` reads a system of `tilttek/rpg-systems` through `RulesFromSystem`: each term — a
condition, a skill, a damage type — gives a card of its category, each attribute a card of the category `attribute`
with its description on the back, each named roll a card of the category `dice` with its notation in the reader's
language on the back. Its terms come first, then its attributes, then its rolls; a category, when one is named, keeps
those of that category only.

Both refuse with `InvalidFlashcard` rules that would give more than `Deck::MAX_CARDS` cards.

## Cards drawn from tables

`CardsFromTables::cards()` gives one card a row of a reference table of `tilttek/reference-tables`:

- the back is the cell of the column `answer`: a text cell by locale, a number or a dice notation as written;
- the front is the table's name and the row, joined by ` — `: `Armor — Plate`. The row is named by the cell of the
  column `label` when one is given, by its key or its range otherwise: `Armor — plate`, `Reaction — 2–5`. Each locale
  of the table's name or of the label has its front;
- the table's source, system, category and page are the card's.

A row without a cell in the answer column, or without a cell in the label column, gives no card. An unknown column, or
a label column that is the answer column, is refused with `InvalidFlashcard`, as is a front beyond 4 000 characters.

## A deck

`Deck` holds the cards learned together under a key of 1 to 96 lowercase letters, digits, `_`, `-` or single dots
between them, and a name by locale. It holds up to `Deck::MAX_CARDS` (10 000) cards, each identifier once, in the order
given: new cards come to a learner in that order.

| Method | What it gives |
|---|---|
| `has()`, `get()` | Whether it holds a card, and the card; `get()` raises `UnknownFlashcard` for one it does not hold. |
| `cards()` | The cards, or those of one category, in the deck's order. |
| `categories()` | The categories of its cards, each once, sorted. |
| `provenances()` | The sources of its cards, each once, in the order they first appear: what a study page credits. |
| `with()`, `without()` | The deck with more cards after its own, or without some; a deck never changes. |
| `fingerprints()` | The fingerprint of each card, by identifier. |

## Changed material

`Flashcard::fingerprint()` is a digest of the card's front and back in every locale, whatever the order of the locales.
When a system's text is corrected, the card keeps its identifier and its schedule, but its fingerprint changes.

An application keeps `Deck::fingerprints()` with each learner's schedules, or once for the deck. Later,
`DeckChanges::between($kept, $deck)` names:

- `added`: the cards the deck holds now and had no fingerprint, in the deck's order;
- `changed`: the cards whose fingerprint differs, in the deck's order;
- `removed`: the identifiers kept that the deck no longer holds, in the order kept.

What to do with them is the application's choice: a changed card may keep its schedule, for a typo, or start again,
through `Study::forget()`; the schedules of removed cards may be kept for a deck that brings them back, since a session
leaves them out.
