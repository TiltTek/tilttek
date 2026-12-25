# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Tilttek\LookingForGroupBundle\TilttekLookingForGroupBundle` | The bundle: its configuration `tilttek_looking_for_group` and its services. |
| `Application\LookingForGroup` | Posting, editing and searching through `Matchmaking`: `post()`, `postFromTemplate()`, `edit()`, `search()`, `suggestsSafetyTool()`, `onboard()`, `requestTable()`, `campaigns()`, `apply()`, `withdraw()`, `forget()`, `applicationMessage()`, `otherTablesOf()`. A public service. |
| `Application\PostRecords` | What members wrote, whose it is and when it goes: `postsOf()`, `applicationsOf()`, `forgetPost()`, `forgetApplication()`, `forgetMember()`, `purge()`. A public service. |
| `Domain\TableSearch` | What a search looks for, its minimum overlap and its limit; `criteria()`. |
| `Domain\TableMatches` | What a search returns: `$matches`, `$partial`, `isEmpty()`; iterable and countable. |
| `Domain\TableMatch` | A post found: the listing as the searcher may see it, its details, the shared minutes. |
| `Domain\OnboardingAnswers` | The answers of a newcomer: `search()`, `reverseRequest()`. |
| `Domain\Contract\RecordLedger` | Who wrote each post and each message, and when, read page by page. |
| `Domain\Contract\UnitOfWork` | Writes that hold together or not at all. |
| `Domain\LedgerEntry`, `Domain\RecordKind` | One entry of the ledger, for a post or an application. |
| `Domain\PurgeResult` | What one purge removed: `$posts`, `$messages`. |
| `Domain\Exception\StoredRowUnreadable` | A row of a table holds a value the bundle never writes; the message names the table and the column, never the value. |
| `Infrastructure\Doctrine\LookingForGroupTables` | The three tables under a prefix: `details()`, `messages()`, `ledger()`, `configure()`. |
| `Infrastructure\Doctrine\DbalTableDetails` | The details of the posts in Doctrine DBAL. |
| `Infrastructure\Doctrine\DbalApplicationMessages` | The messages of the applications in Doctrine DBAL. |
| `Infrastructure\Doctrine\DbalRecordLedger` | The ledger in Doctrine DBAL. |
| `Infrastructure\Doctrine\DbalUnitOfWork` | One transaction of the connection, nested when another is already open. |
| `Infrastructure\Doctrine\LookingForGroupSchemaListener` | Adds the tables to the schema the ORM generates. |
| `Infrastructure\Memory\InMemoryLedger` | The ledger of the "memory" store, for tests and demonstrations, beside the stores in memory of `tilttek/looking-for-group`. |
| `Infrastructure\EventListener\EndedApplicationListener` | Deletes the message of an application declined, lapsed or ended. |
| `Infrastructure\Console\PurgeCommand` | `tilttek:looking-for-group:purge`. |
| `Infrastructure\Privacy\LookingForGroupPrivacy` | The export and the erasure, module `tilttek_looking_for_group` of `phil/privacy-bundle`. |
