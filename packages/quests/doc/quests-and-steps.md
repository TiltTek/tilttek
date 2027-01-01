# Quests and steps

A `Quest` is a list of `Step`s a subject accomplishes. Each step reads the journal of `tilttek/activity`.

## Steps

```php
new Step('play', new Scope(['game.played'], ['system' => 'dnd5e']), 3);
new Step('read', new Scope(['book.read']), 300, StepMeasure::Total);
new Step('publish', new Scope(['sheet.published'])); // a first time
```

- **The scope** names the verbs by pattern — `game.played`, `game.*` or `*` — and the facts the activity's context
  must hold, compared strictly: `true` is not `1`.
- **The measure** says what counts: `Count`, each accepted activity counts one; `Total`, its quantity counts.
- **The target** is 1 to 10^12; a step asking for one activity is a first time.
- **A step's code** is 1 to 64 lower-case letters, digits, `_`, `.` or `-`, starting with a letter, unique in its
  quest.

## Ordered or free

A quest has 1 to 50 steps. Free steps are done in any order, and the quest is accomplished at the moment its last step
is done. **Ordered steps** count an activity for a step only from the moment the step before it was done; a step whose
previous one is not done counts nothing. One activity may count for two steps at once when it falls in both.

## Rewards

A quest declares up to 20 `Reward`s — a kind, what it names in that kind, an amount:

```php
new Reward('points', 'xp', 50);
new Reward('badge', 'explorer');
new Reward('item', 'die:crystal-d20');
```

They are never executed. When the quest is accomplished, `QuestCompleted` carries them with the members they go to,
and the application gives them — a movement of `tilttek/points`, a manual award of `tilttek/badges`, an item of a
collection — through the packages it has, each member their `QuestCompleted::shares($reward)`.

Each member receives the amount, unless the reward is **split**: then the amount is one pot of whole units shared among
the members it goes to in proportion to what their activity brought to the steps, by the largest remainder. Each
receives the whole part of their exact share, then the units left go one each to the largest remainders, ties broken
as the club announced: `Split::Earliest`, the member who contributed first, or `Split::Reference`, by reference. Seven
tokens for activity of five, three and two make exact shares of 3.5, 2.1 and 1.4: 3, 2 and 1, and the seventh to the
largest remainder, 4, 2 and 1. Each `Reward\Share` keeps the exact share, `numerator / denominator`, and whether a unit
came from a remainder, to explain it. A member whose activity brought nothing receives nothing, unless nobody's did.

```php
new Reward('points', 'tokens', 7, Split::Earliest);
```

## A definition from plain values

`QuestReader` reads a quest as a configuration or a database holds it:

```yaml
winter-reading:
    kind: personal            # community, team or duel
    ordered: true
    admission: accept         # or automatic, for a personal or community quest
    opens: '2026-12-21'       # and closes, read in the reader's timezone
    closes: '2027-03-20'
    after: autumn-reading
    steps:
        - { code: start, verbs: ['book.opened'] }
        - { code: read, verbs: ['book.read'], total: 300, context: { genre: rpg } }
    rewards: [{ kind: points, code: xp, amount: 50 }, { kind: points, code: tokens, amount: 7, split: earliest }]
```

A step counts its activities, sums their quantities with `total`, or counts different values with `distinct`:
`{ verbs: ['attendance.recorded'], distinct: [place], count: 5 }` asks for five places, however many times each was
visited. An entry is the name of a context value, `@object` for the activity's object, or `week:day` for the ISO week of
the date the context value `day` holds; several entries count their combinations. An activity without one of them is not
counted, unless the entry may be missing, `?event`. In a quest several members take part in, each brings their own
values.

A step without `count` nor `total` asks for one activity; a step without `code` is named after its place, `step-1`,
`step-2`… A key no quest has is refused, so a typo does not pass silently. A duel takes `duel: { length: P7D }`. A
quest back each day of the club takes `daily`, and a personal quest of the day drawn for each member names its `pool`:
see [Schedules and chains](schedules-and-chains.md).
