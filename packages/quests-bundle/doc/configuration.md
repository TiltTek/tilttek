# Configuration

```yaml
tilttek_quests:
    store: doctrine               # or memory, for tests
    connection: default           # the Doctrine DBAL connection
    timezone: America/Toronto     # the timezone the quests' dates are read in
    catalog: configuration        # or doctrine: the quests are kept in the database
    quests:
        first-steps:
            ordered: true
            steps:
                - { code: play, verbs: ['game.played'], count: 3 }
                - { code: write, verbs: ['sheet.published'] }
            rewards: [{ kind: points, code: xp, amount: 50 }, { kind: badge, code: newcomer }]
        winter-reading:
            admission: accept
            recurs: { from: '12-21', until: '03-20' }
            steps: [{ verbs: ['book.read'], total: 300 }]
        thousand-games:
            kind: community
            opens: '2026-12-01'
            closes: '2027-01-01'
            steps: [{ verbs: ['game.played'], count: 1000 }]
        raid:
            kind: team
            steps: [{ verbs: ['dungeon.cleared'], count: 5 }]
        ten-games:
            kind: duel
            duel: { length: P7D }
            steps: [{ verbs: ['game.played'], count: 10 }]
        riddle-of-the-night:
            daily: { at: '04:00' }
            pool: tonight
            steps: [{ verbs: ['riddle.solved'] }]
    duels:
        offer_lifetime: P7D       # how long a duel offer waits for its answer
    draw:
        pools: { tonight: 2 }     # how many quests of each pool a member draws each day
        at: '04:00'               # the time the club's day turns over at
        timezone: ~               # the club's timezone, the quests' by default
        salt: '%kernel.secret%'   # the site's secret the draws are computed with
    projection: quests            # the name of the projection's checkpoint
    translation_domain: tilttek_quests
    privacy:
        member_kind: member       # a data subject's value is the identifier of member:<value>
```

Each quest is the definition `QuestReader` reads — see the library's documentation on quests and steps, schedules and
chains, and genres. A wrong quest, a broken chain or an unknown timezone fails when the container is compiled, with the
library's message. The quests are configured here or kept in the database — `catalog: doctrine` —, not both.

## Quests of the day

A quest with `daily` comes back each day of the club, at its rollover `at` in its `timezone` — the quests' by
default —: at `04:00`, a game finished at 00:10 counts for the evening before, and the detail shows until when the day
lasts. A personal quest that names a `pool` is one of the quests of the day: with `draw.pools`, each member draws so
many of them each day, the same all day long, from the rollover `draw.at` in `draw.timezone`. A quest of a pool counts
for a member only on the days it is drawn for them; without `draw.pools`, none does.

The draws are computed from the pool, the day, the member, the quest and `draw.salt`, never kept: a rebuild replays
them as they were. The salt is `%kernel.secret%` by default, and the draws are keyed on a key derived from it by
HKDF-SHA256 with a label of their own, never on the secret itself; changing it — or the secret — changes the draws,
the past ones a rebuild replays included. A pool, a rollover or a timezone written wrong fails when the container is compiled.

## Quests that come back

With `phil/almanac` installed, the key `recurs` makes a quest come back each year at dates the almanac computes, whole
days in the configured timezone:

```yaml
recurs: { from: 'easter - 2 days', until: 'easter + 1 day' }   # from Good Friday to Easter Monday
recurs: { from: '10-25', days: 7 }                              # a week from October 25
recurs: { from: 'winter solstice', days: 3 }
```

`from` is a rule in the almanac's words; the quest lasts `days` days — one by default — or `until` the first day of
another rule. Each occurrence is named by the date it opens on, such as `2027-03-26`, and the quest is accomplished
once per occurrence.

The services keep no state between requests: they are safe in a worker. The stores in memory, for tests, empty
themselves when the kernel resets, and the projection forgets what its last rebuild kept for the replay.
