<!-- phil-dev source-sha256=617441d3fa75134e972c821bd43ea612d91591cb4e94ea6121ab2d29fb54289f -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `Character` | Un rôle : son nom, sa présentation, son livret par tour, s'il est facultatif. |
| `Clue` | Un indice remis à un tour ou par l'hôte, à tous les invités ou à un personnage : `isHandedOutByHost()`, `isFor()`. |
| `Accusation` | Le coupable, l'arme et le mobile ; l'`AnswerCheck` puzzle-builder de la solution : `guess()`, `fromGuess()`, `check()`. |
| `Mystery` | Le scénario et son scénario puzzle-builder : `character()`, `clue()`, `check()`. |
| `PartyStage` | Distribution, tours, accusations ou dénouement. |
| `Party` | Une soirée : son hôte, sa distribution, son tour, les indices remis, les accusations : `saved()`, `withCast()`, `at()`, `withHandedOut()`, `withAccusation()`, `isGuest()`, `isSeenBy()`. |
| `Booklet` | Ce que lit le joueur d'un personnage : `of()`. |
| `Reveal` | La solution et ce qu'a donné chaque accusation : `rightGuests()`. |
| `MurderMystery` | Le service : `addMystery()`, `mystery()`, `plan()`, `party()`, `stage()`, `roles()`, `cast()`, `uncast()`, `suggest()`, `start()`, `nextRound()`, `handOut()`, `booklet()`, `booklets()`, `clues()`, `accuse()`, `reveal()`, `result()`. |
| `Contract\MysteryStoreInterface` | Garde les mystères et leurs soirées. |
| `Store\InMemoryMysteryStore` | Le magasin des tests. |
| `Exception\MysteryExceptionInterface` | Toutes les exceptions de la bibliothèque. |
| `Exception\InvalidMystery` | Une valeur hors de sa forme ou de ses bornes, ou un scénario dont les parties ne vont pas ensemble. |
| `Exception\MysteryConflict` | Un coup que la soirée ne peut pas prendre. |
| `Exception\NotAllowed` | Un membre qui ne peut pas faire cela. |
| `Exception\MysteryNotFound` | Aucun mystère. |
| `Exception\PartyNotFound` | Aucune soirée, ou aucune à laquelle le membre prend part. |
