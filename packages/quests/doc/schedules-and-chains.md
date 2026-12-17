# Schedules and chains

## When a quest is open

A quest's `Schedule` says, for any moment, the `Occurrence` it falls in, or null when the quest is closed:

- `Permanent` — always open, one occurrence whose code is empty;
- `Dated` — open from its opening, included, to its closing, excluded; either may be left open, not both;
- `Daily` — back each day of the club, from one rollover to the next, between an opening and a closing when it has
  them;
- a schedule of the application's own — dates that come back each year, read from the definition by a
  `ScheduleReader` given to `QuestReader`. `tilttek/quests-bundle` brings one on `phil/almanac`, under the key
  `recurs`.

An occurrence has a code — empty for a quest open once, the date it opens on for one that comes back —, an opening and a
closing. **A quest is accomplished once per occurrence and subject**: a quest that comes back each Easter is accomplished
again each year, and its progress in a year counts only that year's activity.

`QuestReader` reads `opens` and `closes` in its timezone: midnight in Toronto is not midnight in UTC.

## The club's day and its rollover

A `Rollover` says when a club's day turns over, in the club's timezone: at 04:00 in Montréal, the game finished at
00:10 counts for the evening before. Each day is named by the date it starts on, `2026-12-10`, and lasts from its
rollover, included, to the next, excluded: 23 or 25 hours when the clocks change, and a rollover the clocks skip starts
the day at the first moment after the gap.

```yaml
evening:
    daily: { at: '04:00', timezone: America/Toronto }   # or true: midnight in the reader's timezone
    steps: [{ verbs: ['game.played'], count: 3 }]
```

A `Daily` quest is accomplished once a day. Its occurrence is named by the day and closes at the next rollover: the
member who finished three games at 23:40, 23:50 and 00:10 sees `3 of 3` until 03:59, and when the quest comes back —
`QuestStatus::$occurrence->closesAt`, in the club's timezone; at 04:00 the progress starts over at `0 of 3`. Reading
a status never accomplishes a quest nor gives a reward.

## Quests of the day drawn for each member

A personal quest may belong to a pool, `pool: tonight`. `DailyDraw` draws, each day of the club and for each member, a
number of quests from each pool among those open when the day starts:

```php
$draw = new DailyDraw(Rollover::at('04:00', new DateTimeZone('America/Toronto')), $salt, ['tonight' => 3]);
$evaluator = new Evaluator($catalog, $contributions, $enrolments, $completions, $duels, $draw);

$quests->drawnToday($member, 'tonight'); // DrawnQuests: the codes, the day, until when
```

- **The draw is computed, never kept**: it depends on the pool, the day, the member, the quest and the site's salt
  only. The same day always gives the same quests, a rebuild replays the draws as they were, and adding a quest to a
  pool leaves most draws as they were. Changing the salt or the pools changes the past draws a rebuild replays.
- **The salt is the site's secret**: without it, anyone computes every member's quests of the day. The draws are
  keyed on a key derived from it by HKDF-SHA256 with the label `DailyDraw::KEY_USAGE`, never on the salt itself, so
  that the same secret may serve other uses.
- **A quest of a pool counts for a member only on the days it is drawn for them**: on the other days, its status is
  closed to them, the board leaves it out, and accepting or abandoning it is refused. A pool the draw has no number
  for draws none, and without a draw no quest of a pool counts.
- **An empty draw tells why**: `DrawnQuests::isEmptyPool()` for a pool without quests, `$open` at 0 for a day none of
  them is open. Nothing draws again in a loop.

A quest of the day is best `Daily` on the draw's rollover: its progress then starts over with each draw.

## Chains

`after` names the quest a quest follows. **Accomplishing the first opens the second for the same subject**: only the
activity from that moment on counts for it, and the projection evaluates it at once with the activity that opened it.
For a quest that follows one that comes back, the latest accomplishment opens it.

A catalog checks every chain when it is built: the quest followed exists, it is of the same kind — a team's chain stays
a team's —, and no chain loops back. A duel follows no quest.
