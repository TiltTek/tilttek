# Reference

Every public type of the package, with its role. The services that post and search, `TableSearch`, `TableMatch` and
`OnboardingAnswers` are in `tilttek/looking-for-group-bundle`.

| Type | Role |
|---|---|
| `PostKind` | A table looking for players, players looking for a table; `counterpart()`. |
| `TableDetails` | What a post says of the game: kind, systems, languages, seats, for beginners, safety tools, availability, format, template; `criteria()`. |
| `GameFormat` | A one-shot or a campaign. |
| `SafetyToolPolicy` | Whether a table names a safety tool: optional, recommended, required; `suggests()`, `expect()`. |
| `TableTemplate` | A table posted again and again: `introductory()`, `details()`. |
| `ApplicationMessage` | The message of an application: `of()`. |
| `Discord\ForumAnnouncement` | A post announced in a Discord forum: `of()`, `content()`, `payload()`. |
| `Discord\ForumTags` | The tags of a Discord forum channel by meaning: `for()`. |
| `Seats` | The open seats of a table, the players of a group: `of()`, `listedAs()`, `wantedIn()`. |
| `WeeklySlot` | A slot of every week in local time: `on()`, `weekStart()`, `length()`. |
| `Availability` | A time zone and the slots of a week: `in()`, `overlapWith()`. |
| `Contract\TableDetailsStore` | Where the details of each post are kept: `save()`, `get()`, `getMany()`, `delete()`. |
| `Memory\InMemoryTableDetails` | The details kept in memory, for tests; `reset()`. |
| `Contract\ApplicationMessages` | Where the message of each application is kept: `save()`, `get()`, `delete()`. |
| `Memory\InMemoryApplicationMessages` | The messages kept in memory, for tests; `reset()`. |
| `Exception\LookingForGroupExceptionInterface` | Every exception of the library and of its bundle. |
| `Exception\InvalidPost` | A value out of its shape or its bounds. |
| `Exception\UnknownSystem` | A system the application does not know. |
| `Exception\SafetyToolRequired` | A table without a safety tool on a site that requires one. |
