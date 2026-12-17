# Configuration

```yaml
tilttek_progression:
    store: doctrine            # or memory, for tests
    connection: default
    timezone: America/Toronto  # caps, calendar seasons, and a member's day when nothing says theirs
    tracks:
        player:
            curve: { type: quadratic, base: 50, levels: 60 }
            subject: member    # or object: the gesture's object, such as a character
            seasons: { length: quarter }
            rules:
                games: { verbs: ['game.played'], experience: 20, cap: { amount: 100, period: day } }
                wins: { verbs: ['game.won'], experience: 5, per_quantity: false, context: { ranked: true } }
            milestones:
                veteran: { level: 10 }
                thousand: { experience: 1000 }
        summer-event:
            curve: { type: table, thresholds: [100, 300, 600] }
            seasons:
                named:
                    - { code: summer-2026, start: '2026-06-21', end: '2026-09-22' }
            rules: { games: { verbs: ['game.*'], experience: 10 } }
    streaks:
        daily-play: { verbs: ['game.played'], unit: day, grace: { allowed: 1, window: 7 }, catch_up: '06:00', pause_per_year: 14 }
        weekly-writing: { verbs: ['page.written'], unit: week }
        club-night: { verbs: ['session.played'], schedule: [mon, wed, fri] }
    shared_streaks:
        limit: 5                   # how many shared streaks a member may be part of, invitations included
        lock_factory: lock.factory # the Symfony lock factory that holds that limit across processes
    timezone_context: timezone # the context key that carries the member's timezone; null for the configured one
    day_start: '04:00'         # when members' days start: a game finished at 01:00 counts for the day before
    day_start_context: day_start # the context key that carries the time the member's day starts at
    projection: progression
    translation_domain: tilttek_progression
    privacy:
        member_kind: member
```

| Option | Default | Meaning |
|---|---|---|
| `store` | `doctrine` | `doctrine` or `memory` |
| `connection` | `default` | The DBAL connection of the nine tables |
| `timezone` | `UTC` | The timezone of caps, calendar seasons and members' days |
| `tracks.<name>.curve` | required | `type` (`linear`, `quadratic`, `exponential`, `table`), `step`, `base`, `factor`, `levels` (2 to 1000, 100 by default), `thresholds` |
| `tracks.<name>.subject` | `member` | `member` or `object` |
| `tracks.<name>.seasons` | none | `length` (`month`, `quarter`, `year`) or `named` (a list of `code`, `start`, `end`) |
| `tracks.<name>.rules.<name>` | — | `verbs` (required), `experience` (required, at least 1), `per_quantity` (true), `cap` (`amount`, `period`: `day`, `week`, `month`, `year`, `ever`), `context` |
| `tracks.<name>.milestones.<code>` | — | `experience` (at least 1) or `level` (at least 2) |
| `streaks.<name>` | — | `verbs` (required), `unit` (`day` or `week`), `grace` (`allowed` at least 1, `window` at least 2), `context`, `schedule` (`mon` to `sun`, a daily streak only; every day when empty), `catch_up` (`HH:MM` after a unit ends; null: a gesture always counts for its own unit), `pause_per_year` (0 to 366, 0: no pause) |
| `shared_streaks.limit` | 5 | How many shared streaks a member may be part of, invitations included |
| `shared_streaks.lock_factory` | `lock.factory` | The service of the `LockFactory` whose locks keep two invitations of a member apart, so that the limit holds when two arrive at once; its store must be one every process of the application shares — FrameworkBundle's default, `flock`, holds on one host only. Unused with the `memory` store |
| `timezone_context` | null | The key of the activity's context holding the member's timezone |
| `day_start` | `00:00` | The time, `HH:MM`, members' days start at when nothing says theirs |
| `day_start_context` | null | The key of the activity's context holding the time the member's day starts at, `HH:MM` |
| `projection` | `progression` | The name the projection's checkpoint is kept under |
| `translation_domain` | `tilttek_progression` | The domain of the templates' texts |
| `privacy.member_kind` | `member` | The kind of a data subject's member reference |

Names of tracks, rules, milestones and streaks are kept as written — `daily-play` stays `daily-play` —; context names
follow Symfony's normalisation, `the-role` becoming `the_role`. A curve missing its step, base, factor or thresholds, a
milestone level beyond the curve, a grace that holds no gap, a schedule of a weekly streak, a catch-up that is no time,
a timezone that is none fail when the container is compiled, with the library's `InvalidProgression`; a value of the
wrong kind or out of range fails with Symfony's `InvalidConfigurationException`.

The services keep no state between requests: they are safe in a worker. The stores in memory, for tests, empty
themselves when the kernel resets, and the projection forgets what its last rebuild kept for the replay.
