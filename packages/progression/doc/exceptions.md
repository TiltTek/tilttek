# Exceptions

Every exception of the library implements `Tilttek\Progression\Exception\ProgressionException`.

| Exception | Raised when | Message, for instance |
|---|---|---|
| `InvalidProgression` | A name, a curve, a rule, a cap, a season, a milestone, a grace, a schedule, a catch-up, an excuse, a shared streak's key, a time, a timezone, a date, a purchase, a catalog, a build, a draft or a stored form of drafts is refused | `"Player" is not a track name: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter.` |
| `UnknownTrack` | A track is asked for by a name none has | `No track is named "author".` |
| `UnknownStreak` | A streak is asked for by a name none has | `No streak is named "monthly".` |
| `DraftRefused` | A trial character, or a draft that does not hold together, is applied; `$problems` lists why | `Draft "fighter" does not hold together: The build costs 8, more than the 7 experience it spends.` |
| `StreakRefused` | A pause past the allowance or in the past, an invitation past the limit, an answer from a member the shared streak does not concern | `The streak "daily" is paused at most 14 units in 2026.` |

The verb patterns and the context conditions of a rule are checked by `tilttek/activity`, which raises its own
`InvalidActivity`.
