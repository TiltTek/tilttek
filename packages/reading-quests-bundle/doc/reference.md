# Reference

| Class | Role |
|---|---|
| `TilttekReadingQuestsBundle` | The bundle: its configuration `tilttek_reading_quests`, and the privacy module when `phil/privacy-bundle` is installed. |
| `Application\ReadingTracker` | Records a position: activities, reading stored at its version, events; the current reading, reading again. |
| `Application\ReaderGoals` | Sets, replaces, removes and reads a reader's yearly goal. |
| `Application\Readers` | Checks a reader as the repositories key it; internal. |
| `Domain\ValueObject\StoredReading` | A reading as it is stored: its number, its progress, its version, the total it is counted on. |
| `Domain\Repository\ReadingRepository` | The contract of the readings: the latest reading of a book, a reading saved at its version, a work run in one transaction with the saves. |
| `Domain\Repository\GoalRepository` | The contract of the goals: one per reader and year. |
| `Domain\Exception\ReadingConflict` | A reading stored by another request first; under `ReadingQuestsExceptionInterface`. |
| `Domain\Exception\StaleReading` | A position of another reading than the current one, whose number `$current` gives; under `ReadingQuestsExceptionInterface`. |
| `Infrastructure\DependencyInjection\ReadingQuestsServices` | Registers the services from the configuration, checked when the container is compiled. |
| `Infrastructure\DependencyInjection\OneConnectionPass` | Refuses readings and an activity journal on two connections. |
| `Infrastructure\Doctrine\DbalReadingRepository` | The readings on a DBAL connection; `readingsOf()` and `eraseReader()`. |
| `Infrastructure\Doctrine\DbalGoalRepository` | The goals on a DBAL connection; `goalsOf()` and `eraseMember()`. |
| `Infrastructure\Doctrine\DbalBookShelf` | The books on a DBAL connection; `save()` and `remove()`. |
| `Infrastructure\Doctrine\ReadingTables` | The tables, for the platform of the connection. |
| `Infrastructure\Doctrine\ReadingSchemaListener` | Adds the tables to the schema the ORM generates for their connection. |
| `Infrastructure\Doctrine\Rows` | Reads the values of a row as the drivers give them; internal. |
| `Infrastructure\Memory\InMemoryReadingRepository` | The readings in memory, for tests; `reset()`. |
| `Infrastructure\Memory\InMemoryGoalRepository` | The goals in memory, for tests; `reset()`. |
| `Infrastructure\Privacy\ReadingPrivacy` | Exports and erases a reader's readings and goals for `phil/privacy-bundle`. |

Every class is under `Tilttek\ReadingQuestsBundle`. The services the bundle defines from `tilttek/reading-quests` —
`ReadingRecorder`, `ReadingGoals`, `ReadingActivities`, `ReadingMeasure`, `InMemoryBookShelf` — are documented by that
library.
