# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `SectionKind` | House rules, setting, character options or safety tools. |
| `Audience` | Who reads a section: `gameMaster()`, `everyone()`, `players()`; `includes()`. |
| `Attribution` | The source and the licence of a section's text. |
| `Section` | A section of the handbook, its key, kind, title, body, audience and attribution: `readsAs()`, `isSameAs()`. |
| `Edition` | A published edition, every section included: `section()`, `hasSameSectionsAs()`, `viewFor()`. |
| `PlayerView` | An edition as one player reads it: `section()`, `attributions()`. |
| `ChangeKind` | Added, revised or removed. |
| `Change` | A section that changed for a player: its kind, key and title. |
| `Changes` | What changed for a player between two editions: `between()`, `isEmpty()`. |
| `PlayerHandbook` | The service: `publish()`, `edition()`, `readFor()`, `sectionFor()`, `changesFor()`, `markRead()`, `lastRead()`, `forget()`. |
| `Contract\HandbookStoreInterface` | Keeps the editions and the last read of each player. |
| `Store\InMemoryHandbookStore` | The store of the tests. |
| `Exception\PlayerHandbookExceptionInterface` | Every exception of the library. |
| `Exception\InvalidHandbook` | A value out of its shape or its bounds. |
| `Exception\HandbookConflict` | An edition the handbook cannot take. |
| `Exception\HandbookNotFound` | No handbook, no edition with the number, or no section the player reads with the key. |
