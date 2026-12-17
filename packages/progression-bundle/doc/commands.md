# Commands

| Command | Does |
|---|---|
| `tilttek:progression:sweep` | Finds the streaks broken since the members' last gestures, shared ones included, and dispatches `StreakBroken` or `SharedStreakBroken` for each, once: `3 streaks broke.` |
| `tilttek:progression:show <subject>` | Shows where a member — or a character — stands on every track (season, level, experience, next level, lifetime) and with every streak |
| `tilttek:progression:remind` | Dispatches `StreakInDanger` for each member whose reminder time has come and whose day still asks for its gesture, once a day: `2 members were reminded.` |
| `tilttek:progression:excuse <key> <from> <until> [--streak=…] [--member=…]` | Excuses an outage or a closure, the moments in UTC unless they name their timezone, for the streaks named — every streak when none is — and the members named, such as `--member=member:42` — every member when none is —; `--lift` takes back the excuse of the key; without an argument, lists the excuses, with how many members each names |

Run the sweep and the reminders once an hour from the scheduler: the members' days end at different hours. A subject
that is not a `kind:identifier` reference fails with an error.
