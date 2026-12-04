# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Flashcard` | One card: identifier, kind, front and back by locale, source, category, system, page; reverse card and fingerprint. |
| `CardKind` | Rule, table row or custom: where a card was drawn from. |
| `Direction` | Forward, reverse or both: which way the cards of a source ask. |
| `CardsFromRules` | Cards from rules of `tilttek/rules-lookup`, or from a system of `tilttek/rpg-systems`. |
| `CardsFromTables` | Cards from the rows of a reference table of `tilttek/reference-tables`. |
| `Deck` | The cards learned together, each identifier once, with their categories, sources and fingerprints. |
| `DeckChanges` | The cards added, changed and removed since the fingerprints were kept. |
| `Study` | Sessions, answers, waits, items and schedules sent back to new, on `phil/spaced-repetition`. |
| `StudySession` | The cards of one sitting in order, with the counts of due and unseen cards. |
| `StudyItem` | A card to show and its schedule. |
| `AnswerCheck` | A typed answer compared with the back of a card. |
| `Verdict` | Exact, close or wrong, and the answer it offers. |
| `Exception\FlashcardsExceptionInterface` | Every exception of the package. |
| `Exception\InvalidFlashcard` | A card, a deck or a source of cards out of its shape or bounds. |
| `Exception\UnknownFlashcard` | A card a deck does not hold. |
| `Exception\StudyRefused` | A session or an item asked with what the library does not accept. |
