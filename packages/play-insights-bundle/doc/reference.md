# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Tilttek\PlayInsightsBundle\TilttekPlayInsightsBundle` | The bundle: its configuration `tilttek_play_insights` and its services. |
| `Application\PlayRecorder` | Counts steps, badges, levels and dice on the day they happen; public service. |
| `Application\PlayTallies` | The observer of quests, progression and badges; listens to `QuestCompleted`; public service. |
| `Application\PlayInsights` | The aggregates over a period; public service. |
| `Application\Contract\TallyStore` | The port of the counts; public alias of the configured store. |
| `Application\View\StepCompletion` | The starts, successes and failures of a quest step, and its success rate. |
| `Application\View\LevelDropOff` | The reached and the went-no-further of a level. |
| `Application\View\DayCount` | A count of a name on a day. |
| `Domain\TallyKey` | What a count is kept under: codes only, identifiers refused. |
| `Domain\Tally` | A count of a key on a day. |
| `Domain\TallyKind` | `quest_step`, `badge`, `level`, `die`. |
| `Domain\StepOutcome` | `started`, `succeeded`, `failed`. |
| `Domain\Exception\InvalidTally` | A key, a day or a count refused. |
| `Infrastructure\Doctrine\DbalTallyStore` | The counts on Doctrine DBAL. |
| `Infrastructure\Doctrine\PlayInsightsTables` | The table `tilttek_play_insights_tally`, added to a schema. |
| `Infrastructure\Doctrine\TalliesSchemaListener` | Adds the table to the schema the ORM generates. |
| `Infrastructure\Memory\InMemoryTallyStore` | The counts in memory, for tests. |
| `Infrastructure\Reporting\QuestStepsSeries` | The series `tilttek_play_insights.quest_steps`. |
| `Infrastructure\Reporting\BadgesByDaySeries` | The series `tilttek_play_insights.badges_by_day`. |
| `Infrastructure\Reporting\LevelDropOffSeries` | The series `tilttek_play_insights.level_drop_off`. |
| `Infrastructure\Reporting\DiceRolledSeries` | The series `tilttek_play_insights.dice_rolled`. |
| `Infrastructure\DependencyInjection\PlayInsightsServices` | Registers the services from the configuration. |

The types under `Application`, `Domain` and `Infrastructure` are in the namespace `Tilttek\PlayInsightsBundle`.
