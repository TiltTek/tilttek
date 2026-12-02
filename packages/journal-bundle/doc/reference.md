# Reference

| Class | Role |
|---|---|
| `TilttekJournalBundle` | The bundle: its configuration `tilttek_journal`, and the privacy module when `phil/privacy-bundle` is installed. |
| `Infrastructure\DependencyInjection\JournalServices` | Registers the services from the configuration, checked when the container is compiled. |
| `Infrastructure\Doctrine\DbalJournalStore` | The entries and their blocks on a DBAL connection, each at a version; `authoredBy()` and `eraseAuthor()`. |
| `Infrastructure\Doctrine\JournalTables` | The two tables, for the platform of the connection. |
| `Infrastructure\Doctrine\JournalSchemaListener` | Adds the tables to the schema the ORM generates for their connection. |
| `Infrastructure\Doctrine\Rows` | Reads the values of a row as the drivers give them; internal. |
| `Infrastructure\Event\DispatchingObserver` | Hands each event of the journal to the application's event dispatcher. |
| `Infrastructure\Privacy\JournalPrivacy` | Exports and erases a member's entries for `phil/privacy-bundle`. |

Every class is under `Tilttek\JournalBundle`. The services the bundle defines from `tilttek/journal` and
`tilttek/player-knowledge` — `Journal`, `MarkdownExport`, `InMemoryJournalStore`, `Knowledge` — are documented by
those libraries.
