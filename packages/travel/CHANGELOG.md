# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/travel` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.2.0-alpha.

### Added

- `Itinerary` and `SharedStretch`: a route with the places its legs join, and the stretches two itineraries both travel,
  whichever way each goes.
- `Map\MapPoint`, `Map\Track` and `Map\Detour`: a trail drawn on a flat, invented map, where to leave it to reach a
  place such as a spring, and the metres the side trip adds.
- `Map\WrappedMap`, `Map\Crossing` and `Map\Stroke`: the shortest way between two places of a map whose east and west
  edges join, drawn as two strokes over the edge and kept as one leg.
- `Sea\Causeway` and `Sea\CausewayVisit`: a causeway each low tide clears, the last minute to start back and the minutes
  to spend on the other side.
- `Sea\Drift`, `Sea\Current` and `Sea\DriftMark`: a wreck carried by the currents, with a dated mark at the end of each
  watch and its place at any minute between.
- A fuzz target, `geometry`.

## 0.1.0-alpha - 2026-12-11

### Added

- `Leg` and `Route`: the stretches of a journey, one terrain and whole metres each; `reversed()`, `from()` the rest of
  the route from a position, `terrainAt()`.
- `Transport`: a speed on easy ground and a cost per terrain, in percent; an unlisted terrain is impassable;
  `movingMinutes()` and `quickest()` compare ways to the same place.
- `Pace`, `PaceRule`, `Hazard` and `TravelRules`: versioned rules with the travel and fictional length of a stage, the
  hazard chance, what each pace does to speed, fatigue and hazards, weighted hazards by terrain with their delay,
  fatigue and rations, the rations of a traveller and the speed lost to fatigue.
- `HazardTable` and `HazardCell`: hazard tables that remember, as the hex flower: a marker moves from cell to cell once
  a stage, by weight, and the cell it lands on names the hazard. `TravelRules` takes one as its last argument, in place
  of the draw by weight, and `hazard()` finds a hazard by its identifier; `Planner::plan()` takes the starting cell,
  `Journey::$startCell` and `Stage::$cell` keep the walk, and `continueFrom()` goes on from the cell reached. The move
  is drawn after the roll of the chance, from the stage's own generator: rules without a table draw by weight, and the
  walk depends only on the seed, the stage numbers and the starting cell.
- `Planner`, `Journey` and `Stage`: the stages cut from the start of the route given, in integer arithmetic; each
  stage's hazard drawn from its own generator, seeded by the rules, their version, the seed and the stage's number;
  `continueFrom()` the rest of a journey from where the group stands; fictional minutes and the days crossed; a fuzz
  target.
- `TravelLog`: the stages played, each with its real time, and the fictional time reached.
- `StandardRules`: rules, ten terrains and four transports, written for this library.
- `Exception\TravelExceptionInterface`, `Exception\InvalidTravel` and `Exception\ImpassableTerrain`.
- The package skeleton: `composer.json`, `phil-dev.php` and `composer-dependency-analyser.php`.
- The documentation in `doc/`, one file per topic, indexed by the README.
- `CONTRIBUTING.md`, `SECURITY.md` and `CODE_OF_CONDUCT.md`.
