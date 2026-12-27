# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Campaign` | A campaign: game master, the day it has reached, the days a letter takes; `savedOn()`. |
| `Correspondent` | A member who writes as their character, with the identifier of its sheet and its name. |
| `Letter` | A letter as the game master reads it: its plain text, its cipher, its status, its readers: `isRecipient()`, `reaches()`, `isDeliveredOn()`, `isInTransitOn()`, `isSealBroken()`, `savedFirst()`, `intercepted()`, `sentOn()`, `lost()`, `openedBy()`, `solvedByMember()`, `withdrawnFrom()`, `leftWithoutAnswer()`. |
| `LetterStatus` | Posted, intercepted or lost. |
| `Interception` | By whose hand a letter was stopped, whether it was opened, and on which day. |
| `LetterView` | A letter as one member reads it. |
| `InCharacterMail` | The service: `createCampaign()`, `campaign()`, `advanceTo()`, `enrol()`, `withdraw()`, `correspondents()`, `send()`, `letter()`, `letters()`, `inTransit()`, `awaitingAnswer()`, `leaveUnanswered()`, `inbox()`, `outbox()`, `view()`, `open()`, `solve()`, `intercept()`, `release()`, `reschedule()`, `lose()`. |
| `Contract\GameCipherInterface` | A cipher of the game world, given by the application. |
| `Contract\MailStoreInterface` | Keeps the campaigns, the correspondents and the letters. |
| `Store\InMemoryMailStore` | The store of the tests. |
| `Exception\MailExceptionInterface` | Every exception of the library. |
| `Exception\InvalidMail` | A value out of its shape or its bounds. |
| `Exception\MailConflict` | A change the campaign cannot take. |
| `Exception\NotAllowed` | A member who may not do this. |
| `Exception\CampaignNotFound` | No campaign. |
| `Exception\LetterNotFound` | No letter. |
