# Extension points

The package is at `0.x`: its extension points are stable only from its 1.0 release. Until then, a minor version may
change them, and its CHANGELOG says how.

| To | Do |
|---|---|
| Store the campaign | Implement `Contract\WestMarchesStoreInterface`; the service checks every rule before it writes, `saveCharacter()`, `saveOuting()`, `saveRegion()` and `saveCorrectedReport()` refuse a record that does not follow the revision kept, a new record being at revision 1, and `saveSignup()` and `saveReport()` keep all their records or none, in one transaction. `openOutings()` and `reports()` are read on most pages: answer each with one query. |
| Spread the load | Pass `maxScheduledPerGameMaster` to `WestMarches`, and read `load()` to show who carries what. |
| Keep the rewards even | Read `rewards()`, and compare the means by character. |
| Fill a seat that frees | Show `waitingList()` to the game master of the outing, then call `admit()` with the character they choose. |
| Correct a text | Keep the revision read in the form, and pass it to `correctCharacter()`, `correctRegion()`, `correctOuting()` or `correctReport()`. |
| Choose who reads a page | Pass `Perspective::GameMaster` or `Perspective::Players` to `map()`, `reports()` or `reportOf()`. |
| Decide who may act | The service checks the game masters it is given, not who is signed in: see [Who may ask](west-marches.md#who-may-ask). `retireCharacter()`, for one, is for its player or a game master. |
| Show the board | Read `board()`: `Outing::isReady()` tells whether enough players have signed up, `Outing::isFull()` whether the party is complete, `Outing::suits()` whether a level is within the levels advised. |
