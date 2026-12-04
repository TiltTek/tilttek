# Exceptions

Every exception of the library implements `Exception\FlashcardsExceptionInterface`: catch it to catch them all.

| Exception | Extends | When |
|---|---|---|
| `Exception\InvalidFlashcard` | `InvalidArgumentException` | A card, a deck or a source of cards is out of its shape or its bounds: a bad identifier, key or page, an empty face, a card held twice, more than 10 000 cards, an unknown column. |
| `Exception\UnknownFlashcard` | `OutOfBoundsException` | A deck holds no card of the identifier asked. |
| `Exception\StudyRefused` | `InvalidArgumentException` | A session or an item asked with limits out of bounds, a card with two schedules, too many schedules, or another card's schedule. |

The exceptions of `phil/spaced-repetition` and `tilttek/rpg-systems` reach the caller unchanged when their own values
are refused: a duration of review out of bounds, a text of `Translations` that is not UTF-8.
