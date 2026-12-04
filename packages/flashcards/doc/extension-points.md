# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Keep the decks | Build them from the rules and tables the application reads at warm-up, or keep their cards. |
| Keep the schedules and logs | Store the `Card`s and `ReviewLog`s of `phil/spaced-repetition`, by learner and card identifier. |
| Change the scheduling | Pass `Study` a `Scheduler` with other `Parameters`: retention, steps, maximum interval, trained weights. |
| Draw cards from other material | Build `Flashcard`s with `Flashcard::custom()`, or with an identifier of your own. |
| Say who may study what | Check it in the application before calling `Study`. |

## Identifiers of your own

A source of cards the library does not know gives identifiers under a prefix of its own — `handout/`, `npc/` —, never
under `rule/`, `table/` or `custom/`, and names the material, not its text: an identifier that changes with the text
loses the schedule at each correction. `Flashcard::fingerprint()` is there to see what changed.

## What the library does not do

It keeps no state, sends no message and calls no service: a deck is built in memory, and a session reads the schedules
given. An application that shows a deck to many learners builds the deck once at warm-up, or caches its cards; the
schedules are read per learner, a page of them per session.
