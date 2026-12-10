# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/travel` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## 0.1.0-alpha - 2026-12-11

### Added

- `Leg` and `Route`: the stretches of a journey, one terrain and whole metres each; `reversed()`, `from()` the rest of
  the route from a position, `terrainAt()`.
- `Transport`: a speed on easy ground and a cost per terrain, in percent; an unlisted terrain is impassable;
  `movingMinutes()` and `quickest()` compare ways to the same place.
- `Pace`, `PaceRule`, `Hazard` and `TravelRules`: versioned rules with the travel and fictional length of a stage, the
  hazard chance, what each pace does to speed, fatigue and hazards, weighted hazards by terrain with their delay,
  fatigue and rations, the rations of a traveller and the speed lost to fatigue.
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
