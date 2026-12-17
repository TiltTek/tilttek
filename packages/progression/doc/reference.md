# Reference

| Type | Role |
|---|---|
| `Progression` | Standings, seasons past, milestones, gains, resets, streaks, freezes, pauses, excuses, shared streaks, reminders, sweep, erasure |
| `ProgressionProjection` | The activity turned into experience and streaks, cancellations, rebuilds |
| `ProgressionObserver` | Told of the level changes, milestones, runs begun, streaks in danger, broken streaks and broken shared streaks |
| `Curve`, `Level` | The experience each level starts at; where experience stands |
| `Track`, `Tracks`, `Subject` | A line of progression and whom it rewards; the tracks of an application |
| `Milestone`, `ReachedMilestone` | A step worth a reward; a step reached |
| `LevelChange` | A subject going from one level to another |
| `Standing`, `SeasonResult` | Where a subject stands now; what it reached in a season past |
| `Erasure` | What erasing a member removed |
| `Names` | The names of tracks, rules, milestones and streaks |
| `Experience\ExperienceRule` | Experience for a gesture |
| `Experience\Cap`, `Experience\Period` | The most a rule gives a subject over a period |
| `Experience\Gain` | The experience an activity brought a subject by a rule |
| `Season\Season`, `Season\SeasonSchedule` | A season; which season a moment falls in |
| `Season\CalendarSeasons`, `Season\SeasonLength` | Seasons by month, quarter or year |
| `Season\NamedSeasons` | Named and dated seasons |
| `Streak\StreakRule`, `Streak\StreakRules` | A streak; the streaks of an application |
| `Streak\StreakUnit`, `Streak\Grace` | Days or weeks; the missed units forgiven |
| `Streak\StreakCalculator`, `Streak\StreakStatus` | Counting the runs; where a member stands with a streak |
| `Streak\StreakKeeper` | The gestures, the states, the kept units, the shared streaks, the sweep and the reminders |
| `Streak\Schedule` | The days of the week a daily streak asks for |
| `Streak\Excuse` | A stretch of time the site excuses, for every member or those it names |
| `Streak\SharedStreak`, `Streak\SharedStreakStatus`, `Streak\SharedStreakBroken` | A streak two members keep together; where it stands; its break |
| `Streak\Reminder`, `Streak\StreakStarted`, `Streak\StreakInDanger` | A member's reminder; a run begun, first or resumed; a streak in danger |
| `Contract\SharedStreakLock`, `Lock\InMemorySharedStreakLock`, `Lock\SymfonySharedStreakLock` | The lock that keeps two invitations of a member apart; in one process; on `symfony/lock` |
| `Streak\StreakState`, `Streak\StreakGesture`, `Streak\StreakBroken` | A streak's state; an active unit; a run broken |
| `Streak\TimezoneResolver`, `Streak\FixedTimezone`, `Streak\ContextTimezone` | The timezone of a member's day |
| `Contract\DayStartResolver`, `Streak\FixedDayStart`, `Streak\ContextDayStart` | When a member's day starts |
| `Store\ExperienceStore`, `Store\InMemoryExperienceStore`, `Store\Total` | Where the gains are kept; a total |
| `Store\MilestoneStore`, `Store\InMemoryMilestoneStore` | Where the milestones reached are kept |
| `Store\StreakStore`, `Store\InMemoryStreakStore` | Where the streaks are kept |
| `Build\Purchase`, `Build\Catalog` | What the experience of a track buys in a game |
| `Build\Build` | The ranks a character holds, or would hold |
| `Build\Drafts`, `Build\Draft`, `Build\Application` | The drafts and trial characters of a character; the draft applied |
| `Build\Problem`, `Build\Flaw` | Why a draft does not hold together |
| `Build\DraftsCodec` | The stored form of the drafts |
| `Exception\ProgressionException` and its five exceptions | [Exceptions](exceptions.md) |
