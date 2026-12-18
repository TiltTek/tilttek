# Reports

`PlayInsights` reads the counts over a `Period` of `phil/reporting-bundle`: its days run from the day of its start to
the day of its last second, in the configured time zone.

| Method | Gives |
|---|---|
| `stepCompletion($period)` | A `StepCompletion` per quest step — starts, successes, failures and `successRate()` —, by quest then step. |
| `badgesByDay($period)` | A `DayCount` per day and badge, by day then badge. |
| `levelDropOff($period)` | A `LevelDropOff` per level of each track: how many reached it and how many went no further. |
| `diceRolled($period)` | The dice rolled by type, the most rolled first. |
| `days($period)` | The days of the period, written `Y-m-d`. |

The drop-off of a level is the number who reached it less the number who reached the next, never below zero. Over a
period, the two are counted among different players — a player who reached level 4 last month and level 5 this month
is counted at level 5 only —, so read it over periods long against the time a level takes.

## The series

Each aggregate is a `SeriesSource` of `phil/reporting-bundle`, which a dashboard widget names by its key:

| Key | Labels | Series |
|---|---|---|
| `tilttek_play_insights.quest_steps` | `quest › step` | Started, Succeeded, Failed |
| `tilttek_play_insights.badges_by_day` | each day of the period | one per badge |
| `tilttek_play_insights.level_drop_off` | `track · level` | Reached, Went no further |
| `tilttek_play_insights.dice_rolled` | each type of die | Dice |

A chart holds 500 labels and 24 series. Past 500 quest steps, the steps started most are kept, still in their order;
past 500 levels or types of die, the first are kept. Past 24 badges, the 23 unlocked most keep their own series and the
others are summed in "Other badges". The titles are English; a widget's `title` gives another.

```yaml
phil_reporting:
    dashboards:
        play:
            title: Play
            period: last_30_days
            widgets:
                - { series: tilttek_play_insights.quest_steps, title: Quest steps }
                - { series: tilttek_play_insights.badges_by_day, chart: line }
                - { series: tilttek_play_insights.level_drop_off, render: table }
                - { series: tilttek_play_insights.dice_rolled, chart: pie }
```
