# Reference

Every public type of the package, with its role.

| Type | Role |
|---|---|
| `Leg` | A stretch of one terrain, in whole metres. |
| `Route` | The legs of a journey: `of()`, `reversed()`, `from()`, `terrainAt()`. |
| `Transport` | A speed and terrain costs: `canCross()`, `costOf()`, `blockedOn()`, `movingMinutes()`, `quickest()`. |
| `Pace` | Slow, normal, fast: the pace the group chooses. |
| `PaceRule` | What a pace does: speed, fatigue, hazard chance. |
| `Hazard` | What may befall the group: weight, terrains, delay, fatigue, rations; `canHappenOn()`. |
| `HazardCell` | A cell of a hazard table: its hazard or none, its moves by weight; `moveFor()`. |
| `HazardTable` | A hazard table that remembers: its cells and the start of its marker; `cell()`. |
| `TravelRules` | The versioned rules: stage length, hazard chance, paces, hazards, rations, fatigue, hazard table; `pace()`, `hazard()`, `hazardsOn()`. |
| `StandardRules` | Rules, terrains and transports to start with: `rules()`, `onFoot()`, `horse()`, `wagon()`, `boat()`, `transports()`. |
| `Planner` | The stages of a route under the rules: `plan()`, `continueFrom()`. |
| `Journey` | A planned journey and what replays it: `stage()`, `lastStage()`, `endsAt()`, `minutes()`, `days()`, `rations()`, `fatigue()`, `hazardous()`. |
| `Stage` | One stage: positions, fictional times, moving and delay, hazard, fatigue, rations, arrival, cell of the hazard table. |
| `TravelLog` | The stages played and their real time: `of()`, `played()`, `next()`, `playedStages()`, `playedAt()`, `fictionalNow()`, `realSeconds()`. |
| `Itinerary` | A route and the places its legs join: `positions`, `reversed()`, `sharedWith()`. |
| `SharedStretch` | A stretch two itineraries travel: its places, its positions on each, whether they go the same way. |
| `Map\MapPoint` | A spot on a flat, invented map: metres east and north; `equals()`, `metresTo()`. |
| `Map\Track` | A trail as drawn: `through()`, `route()`, `detourTo()`. |
| `Map\Detour` | A side trip: where it leaves the track, how far the place is, the metres it adds. |
| `Map\WrappedMap` | A map whose east and west edges are one: `place()`, `crossing()`. |
| `Map\Crossing` | The shortest way between two places of a wrapped map: its metres, its strokes; `leg()`. |
| `Map\Stroke` | A straight line to draw. |
| `Sea\Causeway` | A causeway cleared by each low tide: `visit()`. |
| `Sea\CausewayVisit` | A crossing and the return before the sea: opening, low tide, departure, last minute to leave, minutes there. |
| `Sea\Current` | A heading, a speed and their minutes. |
| `Sea\Drift` | A wreck left to the currents: `marks()`, `at()`. |
| `Sea\DriftMark` | Where the wreck is at a fictional minute. |
| `Exception\TravelExceptionInterface` | Every exception of the library. |
| `Exception\InvalidTravel` | A value out of its shape or its bounds. |
| `Exception\ImpassableTerrain` | A terrain the transport cannot cross. |
