<!-- phil-dev source-sha256=9dfbe2e330787ecfcb7efd1dc975b82584bdb7c20b6f617347ade9a4056f8267 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Character` | Un rôle : son nom, sa présentation, son livret par tour, s'il est facultatif. |
| `Clue` | Un indice remis à un tour ou par l'hôte, à tous les invités ou à un personnage : `isHandedOutByHost()`, `isFor()`. |
| `Accusation` | Le coupable, l'arme et le mobile ; l'`AnswerCheck` puzzle-builder de la solution : `guess()`, `fromGuess()`, `check()`. |
| `HostGuide` | L'ouverture à lire à voix haute et le guide de chaque tour, sans la solution : `round()`. |
| `Mystery` | Le scénario et son scénario puzzle-builder : `character()`, `clue()`, `check()`. |
| `PartyStage` | Distribution, tours, accusations ou dénouement. |
| `Party` | Une soirée : son hôte, sa distribution, son tour, les indices remis, les accusations : `saved()`, `withCast()`, `withReplacement()`, `at()`, `withHandedOut()`, `withAccusation()`, `isGuest()`, `isSeenBy()`. |
| `Booklet` | Ce que lit le joueur d'un personnage : `of()`. |
| `Reveal` | La solution et ce qu'a donné chaque accusation : `rightGuests()`. |
| `MurderMystery` | Le service : `addMystery()`, `mystery()`, `plan()`, `party()`, `stage()`, `roles()`, `cast()`, `uncast()`, `castLate()`, `replace()`, `suggest()`, `start()`, `nextRound()`, `handOut()`, `booklet()`, `booklets()`, `guide()`, `clues()`, `accuse()`, `reveal()`, `result()`. |
| `Contract\MysteryStoreInterface` | Garde les mystères et leurs soirées. |
| `Store\InMemoryMysteryStore` | Le magasin des tests. |
| `Exception\MysteryExceptionInterface` | Toutes les exceptions de la bibliothèque. |
| `Exception\InvalidMystery` | Une valeur hors de sa forme ou de ses bornes, ou un scénario dont les parties ne vont pas ensemble. |
| `Exception\MysteryConflict` | Un coup que la soirée ne peut pas prendre. |
| `Exception\NotAllowed` | Un membre qui ne peut pas faire cela. |
| `Exception\MysteryNotFound` | Aucun mystère. |
| `Exception\PartyNotFound` | Aucune soirée, ou aucune à laquelle le membre prend part. |
