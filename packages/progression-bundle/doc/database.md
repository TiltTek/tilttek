# Database

| Table | One row per | Key | Holds |
|---|---|---|---|
| `tilttek_progression_gain` | track, rule and activity | `track, rule_name, activity` | the subject, the member, the amount, the moment, the season, whether its notice was given |
| `tilttek_progression_milestone` | subject, track, milestone and season | `subject, track, milestone, season` | the member, the moment, the activity, whether its notice was given |
| `tilttek_progression_streak_gesture` | streak and activity | `streak, activity` | the member, the unit, the moment |
| `tilttek_progression_streak_freeze` | member, streak and unit | `member, streak, unit` | — |
| `tilttek_progression_streak_state` | member and streak | `member, streak` | the current and best runs, the run's start, the last active unit, the timezone and the day start of the last gesture |
| `tilttek_progression_streak_pause` | member, streak and unit | `member, streak, unit` | — |
| `tilttek_progression_streak_excuse` | excuse | `excuse_key` | the start and the end, the streaks it names as a JSON list, empty for all, and the members it names as a JSON list of references, empty — or null, for the rows written before the column — for all |
| `tilttek_progression_shared_streak` | shared streak | `share_key` | the streak, the inviter, the invitee, when it was invited and accepted — null until then —, the run it was last seen on — 0 by default — and the last unit both members were active |
| `tilttek_progression_streak_reminder` | member and streak | `member, streak` | the time of the reminder, in minutes after midnight, and the last unit it was told for |

The tables are added to the schema the ORM generates for the configured connection by `ProgressionSchemaListener`, so
`doctrine:migrations:diff` writes their migration and `doctrine:schema:validate` does not ask to drop them. An
application that already has the first five tables gets the four others from the same diff.

Gains, milestones, gestures, frozen and paused units, excuses and shared streaks are inserted by a statement that writes
nothing when the row is there — `ON CONFLICT DO NOTHING` on PostgreSQL, `INSERT IGNORE` on MySQL and MariaDB, `INSERT OR
IGNORE` on SQLite; elsewhere a plain insertion, whose unique violation reaches the caller —, so an activity counts once
even when two processes write it. Totals are sums, never fields. The `delivered` column of the gains and the milestones
is true by default, for the rows written before it, false on insertion, and turned true by an update conditional on it
once the event was dispatched. The `day_start` column of the states, in minutes after midnight, is 0 by default, for the
rows written before it. Dates are written in UTC, to the second; units are day or week numbers.

The `members` column of the excuses and the `current_run` and `last_active` columns of the shared streaks came with the
bundle's next version: an application that already has the tables gets them from its next `doctrine:migrations:diff`.
