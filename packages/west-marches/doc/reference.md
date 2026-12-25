# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `GameMaster` | A member of the group of game masters, active or stepped back. |
| `Character` | A character of the roster: player, level, gold, status, revision; `isActive()`, `withPlayer()`, `withName()`, `signedUp()`, `retired()`, `after()`. |
| `CharacterStatus` | Active, dead or retired. |
| `Outing` | An outing on the board, its party, its waiting list and the levels it advises: `characters()`, `players()`, `waitingCharacters()`, `waitingPlayers()`, `date()`, `isFull()`, `isReady()`, `suits()`, `scheduled()`, `withSignup()`, `withWaiting()`, `withoutWaiting()`, `withAdmitted()`, `without()`, `corrected()`, `played()`, `cancelled()`. |
| `OutingStatus` | Proposed, scheduled, played or cancelled; `isOpen()`. |
| `Signup` | A character in a party or on a waiting list, with the player who played it then. |
| `WaitingCharacter` | A character waiting for a seat: since when, the last outing of its player, whether it can be admitted. |
| `CharacterOutcome` | What one character brought back: gold, levels, death. |
| `OutingReport` | The report of an outing: summary, outcomes, regions found, notes; `outcome()`, `forPlayers()`, `corrected()`. |
| `Region` | A region of the shared map, with its description and its secret; `corrected()`. |
| `MapRegion` | One region as a perspective sees it, with the outing that found it first; `isDiscovered()`. |
| `GameMasterLoad` | The outings one game master holds and has run. |
| `GameMasterRewards` | The gold and the levels one game master has given: `goldPerCharacter()`, `levelsPerCharacter()`. |
| `Perspective` | The game masters, or the players. |
| `WestMarches` | The service: `addGameMaster()`, `retireGameMaster()`, `gameMasters()`, `load()`, `rewards()`, `addCharacter()`, `character()`, `roster()`, `correctCharacter()`, `retireCharacter()`, `transferCharacter()`, `addRegion()`, `correctRegion()`, `region()`, `map()`, `propose()`, `correctOuting()`, `outing()`, `board()`, `signUp()`, `joinWaitingList()`, `leaveWaitingList()`, `waitingList()`, `admit()`, `withdraw()`, `take()`, `handOver()`, `reschedule()`, `cancel()`, `report()`, `correctReport()`, `reportOf()`, `reports()`, `outingsOf()`. |
| `Contract\WestMarchesStoreInterface` | Keeps the game masters, the roster, the outings, the regions and the reports. |
| `Store\InMemoryWestMarchesStore` | The store of the tests. |
| `Exception\WestMarchesExceptionInterface` | Every exception of the library. |
| `Exception\InvalidWestMarches` | A value out of its shape or its bounds. |
| `Exception\MarchesConflict` | A change the campaign cannot take. |
| `Exception\NotAGameMaster` | A member who may not do this. |
| `Exception\OutingNotFound` | No outing. |
| `Exception\CharacterNotFound` | No character. |
| `Exception\RegionNotFound` | No region. |
