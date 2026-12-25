<!-- phil-dev source-sha256=a972e9b725211d9b7d252e6fc15b95136b206fc8679f781f25577561157dc941 -->
# Référence

Chaque type public du paquet, avec son rôle.

| Type | Rôle |
|---|---|
| `GameMaster` | Un membre du groupe de meneurs, actif ou retiré. |
| `Character` | Un personnage du registre : joueur, niveau, or, état, révision ; `isActive()`, `withPlayer()`, `withName()`, `signedUp()`, `retired()`, `after()`. |
| `CharacterStatus` | Actif, mort ou retiré. |
| `Outing` | Une sortie au tableau, son groupe, sa liste d'attente et les niveaux qu'elle conseille : `characters()`, `players()`, `waitingCharacters()`, `waitingPlayers()`, `date()`, `isFull()`, `isReady()`, `suits()`, `scheduled()`, `withSignup()`, `withWaiting()`, `withoutWaiting()`, `withAdmitted()`, `without()`, `corrected()`, `played()`, `cancelled()`. |
| `OutingStatus` | Proposée, prévue, jouée ou annulée ; `isOpen()`. |
| `Signup` | Un personnage dans un groupe ou sur une liste d'attente, avec le joueur qui le jouait alors. |
| `WaitingCharacter` | Un personnage qui attend une place : depuis quand, la dernière sortie de son joueur, s'il peut être admis. |
| `CharacterOutcome` | Ce qu'un personnage rapporte : or, niveaux, mort. |
| `OutingReport` | Le compte rendu d'une sortie : résumé, résultats, régions trouvées, notes ; `outcome()`, `forPlayers()`, `corrected()`. |
| `Region` | Une région de la carte commune, avec sa description et son secret ; `corrected()`. |
| `MapRegion` | Une région telle qu'une perspective la voit, avec la sortie qui l'a trouvée la première ; `isDiscovered()`. |
| `GameMasterLoad` | Les sorties qu'un meneur tient et celles qu'il a menées. |
| `GameMasterRewards` | L'or et les niveaux qu'un meneur a donnés : `goldPerCharacter()`, `levelsPerCharacter()`. |
| `Perspective` | Les meneurs, ou les joueurs. |
| `WestMarches` | Le service : `addGameMaster()`, `retireGameMaster()`, `gameMasters()`, `load()`, `rewards()`, `addCharacter()`, `character()`, `roster()`, `correctCharacter()`, `retireCharacter()`, `transferCharacter()`, `addRegion()`, `correctRegion()`, `region()`, `map()`, `propose()`, `correctOuting()`, `outing()`, `board()`, `signUp()`, `joinWaitingList()`, `leaveWaitingList()`, `waitingList()`, `admit()`, `withdraw()`, `take()`, `handOver()`, `reschedule()`, `cancel()`, `report()`, `correctReport()`, `reportOf()`, `reports()`, `outingsOf()`. |
| `Contract\WestMarchesStoreInterface` | Garde les meneurs, le registre, les sorties, les régions et les comptes rendus. |
| `Store\InMemoryWestMarchesStore` | Le magasin des tests. |
| `Exception\WestMarchesExceptionInterface` | Chaque exception de la bibliothèque. |
| `Exception\InvalidWestMarches` | Une valeur hors de sa forme ou de ses bornes. |
| `Exception\MarchesConflict` | Un changement que la campagne ne peut pas prendre. |
| `Exception\NotAGameMaster` | Un membre qui ne peut pas faire cela. |
| `Exception\OutingNotFound` | Aucune sortie. |
| `Exception\CharacterNotFound` | Aucun personnage. |
| `Exception\RegionNotFound` | Aucune région. |
