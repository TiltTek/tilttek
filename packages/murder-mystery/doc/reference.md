# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Character` | A role: its name, its introduction, its booklet by round, whether optional. |
| `Clue` | A clue handed out in a round or by the host, to every guest or to one character: `isHandedOutByHost()`, `isFor()`. |
| `Accusation` | The culprit, the weapon and the motive; the puzzle-builder `AnswerCheck` of the solution: `guess()`, `fromGuess()`, `check()`. |
| `HostGuide` | The opening to read aloud and the guide of each round, without the solution: `round()`. |
| `Mystery` | The script and its puzzle-builder scenario: `character()`, `clue()`, `check()`. |
| `PartyStage` | Casting, playing, accusing or revealed. |
| `Party` | An evening: its host, its cast, its round, the clues handed out, the accusations: `saved()`, `withCast()`, `withReplacement()`, `at()`, `withHandedOut()`, `withAccusation()`, `isGuest()`, `isSeenBy()`. |
| `Booklet` | What the player of a character reads: `of()`. |
| `Reveal` | The solution and what each accusation gave: `rightGuests()`. |
| `MurderMystery` | The service: `addMystery()`, `mystery()`, `plan()`, `party()`, `stage()`, `roles()`, `cast()`, `uncast()`, `castLate()`, `replace()`, `suggest()`, `start()`, `nextRound()`, `handOut()`, `booklet()`, `booklets()`, `guide()`, `clues()`, `accuse()`, `reveal()`, `result()`. |
| `Contract\MysteryStoreInterface` | Keeps the mysteries and their parties. |
| `Store\InMemoryMysteryStore` | The store of the tests. |
| `Exception\MysteryExceptionInterface` | Every exception of the library. |
| `Exception\InvalidMystery` | A value out of its shape or its bounds, or a script whose parts do not fit. |
| `Exception\MysteryConflict` | A move the party cannot take. |
| `Exception\NotAllowed` | A member who may not do this. |
| `Exception\MysteryNotFound` | No mystery. |
| `Exception\PartyNotFound` | No party, or none the member takes part in. |
