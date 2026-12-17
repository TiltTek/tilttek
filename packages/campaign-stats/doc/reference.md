# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Session` | A session held, with its length and players, or cancelled: `held()`, `cancelled()`, `isHeld()`. |
| `SessionOutcome` | Held or cancelled. |
| `Milestone` | A milestone of the campaign: kind, label, date, session. |
| `MilestoneKind` | A level reached, a step of the story, a memorable moment. |
| `Roll` | One die rolled by a player, with its natural result. |
| `Period` | The span covered, both ends included: `between()`, `contains()`. |
| `CampaignStatistics` | The statistics of a campaign, computed when asked: `summary()`, `luckOf()`. |
| `CampaignSummary` | A campaign in numbers: sessions, minutes, attendance, milestones, dice; `averageMinutes()`, `attendanceOf()`, `milestonesOf()`. |
| `Attendance` | The sessions a player came to out of those held: `rate()`. |
| `DiceSummary` | Rolls added up by kind of die: `of()`, `ofTable()` for the table's share, `rolls()`, `die()`. |
| `DieTally` | The rolls of one kind of die: total, highest and lowest faces, `average()`, `expectedAverage()`. |
| `Contract\CampaignSource` | The port the statistics read a campaign from. |
| `Store\InMemoryCampaignSource` | A campaign kept in memory, for the tests and the examples. |
| `Exception\CampaignStatsExceptionInterface` | Every exception of the library. |
| `Exception\InvalidCampaignStats` | A value out of its shape or its bounds. |
| `Exception\PrivateLuck` | A player's luck asked by someone else. |
