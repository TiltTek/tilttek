# Journeys

## Routes

A `Leg` is a stretch of one terrain: a terrain slug — lowercase letters and digits joined by single hyphens, 64 bytes
at most — and 1 to 10 000 000 whole metres. A `Route` holds 1 to 1 000 legs in the order they are travelled; a
position on it is a number of metres from its start. No coordinate on a real map is needed.

| Method | Gives |
|---|---|
| `Route::of($leg, ...$legs)` | A route of these legs. |
| `reversed()` | The way back, its legs in the other order. |
| `from($position)` | The rest of the route from a position, 0 up to but not including its end; a leg is cut where the position falls. |
| `terrainAt($position)` | The terrain under a position; where two legs meet, the leg that starts there. |

## Transports and terrain costs

A `Transport` has an identifier, a speed on easy ground of 100 to 200 000 metres per hour, and a cost for each terrain
it crosses: a percentage of the time easy ground takes, 10 to 10 000; 100 on a road, 250 where a stretch takes two and a
half times as long. A terrain the transport does not list cannot be crossed: planning a route over it throws
`ImpassableTerrain`.

| Method | Gives |
|---|---|
| `canCross($terrain)`, `costOf($terrain)` | Whether the transport crosses a terrain, and its cost. |
| `blockedOn($route)` | The terrains of a route it cannot cross, each once. |
| `movingMinutes($route)` | The minutes of moving at full speed, rounded up, or `null` when the route is blocked. |
| `quickest(...$routes)` | The route it travels in the fewest minutes, the first given on a tie, or `null`. |

The same map gives different ways to different transports: the short pass suits walkers, while the wagon gains time
by following the valley.

## Rules

`TravelRules` sets how a journey is planned:

| Part | Shape |
|---|---|
| `id`, `version` | A slug, and one to three numbers joined by dots, such as `1.0`. |
| `travelMinutes` | 1 to 1 440 minutes of moving in a stage. |
| `stageMinutes` | The fictional length of a stage, rests and nights included: at least its travel minutes and 60, at most 10 080. |
| `hazardChance` | 0 to 100 percent chance of a hazard on a stage. |
| `paces` | A `PaceRule` for each `Pace` — slow, normal, fast — by its value. |
| `hazards` | 0 to 200 `Hazard`s, each identifier once. |
| `rationsPerTraveller` | 0 to 100 rations each traveller eats on a stage. |
| `fatiguePenalty` | 0 to 10 percent of speed lost per point of fatigue. |
| `table` | A `HazardTable` whose cells name the hazards, or `null` to draw them by weight. |

A `PaceRule` gives the speed, 10 to 400 percent of the transport's; the fatigue it adds per stage, -9 to 9, below
zero when the group recovers; and the points it adds to the chance of a hazard, -100 to 100.

A `Hazard` has an identifier the application names and describes, a weight of 1 to 1 000 against the others, the
terrains it may happen on (none means anywhere), and what it costs: 0 to 1 440 minutes of moving lost, 0 to 9 points
of fatigue, 0 to 1 000 rations.

A group's fatigue runs from 0 to 9. At most 9 points of 10 percent, a group keeps at least a tenth of its speed.

The rules are versioned: a table that changes its rules publishes a new version, and a journey planned by the old
rules is replayed by them. `StandardRules` gives rules to start with, written for this library and tied to no
published game:

| Part | Standard |
|---|---|
| A stage | 8 hours of moving in 24. |
| Hazards | One stage in five; lost trail, storm, spoiled rations, rockslide, flooded ford, mire, sandstorm, rough water. |
| Paces | Slow: 75 % of the speed, 1 point of fatigue recovered, 5 points less of hazard; normal: as is; fast: 130 %, 1 point of fatigue, 10 points more of hazard. |
| Rations and fatigue | One ration per traveller a stage; 5 % of speed lost per point of fatigue. |
| Terrains | Road, trail, plains, forest, hills, mountains, swamp, desert, river, sea. |
| Transports | On foot (4 km/h), horse (6 km/h), wagon (3.5 km/h, no mountains, swamps or deserts), boat (5 km/h, rivers and seas only). |

## Stages

`Planner::plan()` takes a route, a transport, a pace, a seed, the number of travellers (1 to 1 000), the fictional
minute of the departure (0 to 10^15) and the group's fatigue then (0 to 9). It cuts the route from its start, stage
after stage:

1. The stage draws its hazard: a roll of 1 to 100 under the chance of the rules plus that of the pace, then a hazard
   among those of the terrain under the group, by weight; under a hazard table, the hazard of the cell the marker
   lands on, if it may happen on that terrain.
2. The hazard's delay, at most the stage's travel minutes, is taken from the minutes of moving.
3. The group moves for the minutes left, at the transport's speed times the pace's percent times what fatigue leaves,
   each terrain slowing it by its cost. A stretch takes whole minutes, rounded up.
4. The fatigue changes by the pace and the hazard, within 0 to 9; the rations are those of the travellers plus those
   the hazard costs.

A `Stage` holds its number, the pace chosen, its positions `from` and `to` and its `metres`, its fictional `startsAt`
and `endsAt`, its `travelMinutes` and `delayMinutes`, the hazard drawn or `null`, the fatigue after it, its rations,
whether it `arrives`, and the `cell` of the hazard table it landed on, or `null` without a table. A stage lasts the
rules' `stageMinutes`; the last one ends on arrival. A stage whose delay takes all its travel minutes leaves the group
in place. A journey of more than 1 000 stages is refused.

The way back is planned from `Route::reversed()`: on a 23 km trail at 10 km a day, the nights of the way out fall at
kilometres 10 and 20 from the village, those of the way back at 10 and 20 from the mine, not at 3 and 13.

`Planner::continueFrom($journey, $afterStage, $pace, $transport)` plans the rest of a journey from where the group
stands after a stage: from the end of that stage, at its fictional end, with its fatigue, with a new pace and,
optionally, a new transport. Its stages keep counting from the stage after; their positions are metres along the rest
of the route. Under a hazard table, the marker goes on from the cell it landed on at that stage.

## Hazard tables

A table that remembers, as the hex flower is: the hazard of a stage depends on the one before it, so a storm tends to
follow unsettled weather and a calm stretch tends to last. A `HazardTable` holds 1 to 100 `HazardCell`s and the cell
the marker starts on. A cell has an identifier, the identifier of a hazard of the rules or `null` for a calm cell, and
1 to 20 moves: the cells the marker may go to next, itself included, each with a weight of 1 to 1 000. Every move leads
to a cell of the table, and every hazard a cell names is one of the rules.

```php
use Tilttek\Travel\HazardCell;
use Tilttek\Travel\HazardTable;

$weather = new HazardTable('calm', [
    new HazardCell('calm', null, ['calm' => 4, 'unsettled' => 2]),
    new HazardCell('unsettled', null, ['calm' => 2, 'unsettled' => 2, 'storm' => 2]),
    new HazardCell('storm', 'storm', ['unsettled' => 3, 'storm' => 3]),
]);
```

Given to `TravelRules` as `table`, it replaces the draw by weight. On each stage, after the roll of the chance, the
marker moves once from its cell, by weight; the cell it lands on names the hazard. The roll of the chance still
decides whether the hazard strikes, and the terrain whether it may happen there: set the chance to 100 to let the table
alone decide. The marker moves on every stage, struck or not.

`Planner::plan()` takes the cell the marker stands on at the departure as its last argument, the table's start when
`null`; a cell is refused when the rules have no table. `Journey::$startCell` keeps it, for the replay.

## The seed

Each stage draws from its own generator — `Xoshiro256**` seeded by the SHA-256 of the rules' identifier, their version,
the seed and the stage's number, joined by zero bytes. The same rules, seed, route, transport, pace and starting state
give the same journey; a stage keeps its draw when the stages before it change. A `Journey` keeps the rules'
identifier and version, the seed, the route, the transport, the travellers, the departure, the starting fatigue and the
starting cell, so the application can store them and replay it.

Under a hazard table, the marker's move is drawn from the same generator, after the roll of the chance: rules without a
table draw exactly what they drew before. The walk carries from stage to stage, yet it depends only on the seed, the
stage numbers and the starting cell, never on the pace, the route or the hazards that struck: a change of pace in the
middle of a journey leaves the marker where it was.

## Fictional and real time

Fictional time is counted in minutes from a midnight the application chooses. `Journey::minutes()` is the fictional
time from the departure to the arrival; `Journey::days()` the midnights crossed, the days to move a calendar forward by,
such as tilttek/fantasy-calendar's `CurrentDate::advancedBy()`.

Real time is the table's. `TravelLog::of($journey)` starts a log; `played($at)` plays the next stage at a real
`DateTimeImmutable`, never before the stage before it. `fictionalNow()` is the end of the last stage played, or the
departure; `playedAt($number)`, `firstPlayedAt()`, `lastPlayedAt()` and `realSeconds()` read the real side. Three
weeks on the road may take one evening, and one dangerous day three sessions.

What the group chose — its pace, its transport — and what chance brought — the hazards — are kept apart on each stage.
