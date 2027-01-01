# Changelog

[Français](CHANGELOG.fr.md)

All notable changes to `tilttek/tournament` will be documented in this file.

Updates should follow the [Keep a CHANGELOG](https://keepachangelog.com/) principles.

## Unreleased

The next version is 0.3.0-alpha.

### Added

- `Event\TournamentFinished::$replaced` and `displaced()`: after a correction, the podium the new one replaces, and the
  participants who lost their place, so that the organiser is told which prizes to look at. Nothing is taken back.
- `TournamentState::$told`, the last podium told, which a `TournamentStore` of your own keeps and gives back: without it,
  a correction that has the final played again no longer says which podium was replaced.

## 0.2.0-alpha - 2026-12-29

### Security

- `tilttek/rating` before 0.2 is refused: a replay of its ratings undid what changed while it ran, and made a rating
  its member had hidden public again.
- A table in conflict keeps its first entry and the last contrary one of each person: a participant who entered result
  after result made the state of the tournament grow without limit.

### Added

- `ScheduledGame::$outcome`: how the match ended, or the forfeit to come of a match of a pool against a participant who
  withdrew.

### Changed

- **Breaking**: `TournamentState` has two more fields, `entrants` and `over`, that a `TournamentStore` of your own keeps
  and gives back; without `entrants`, reading a stage begun after the first raises `InvalidTournament`, and without
  `over`, a tournament that ended does not say so.
- **Breaking**: `Event\TournamentFinished::$winner` is null when the tournament ends without a champion.
- A conflict waiting in any round holds the next round and the end of the tournament, not only one of the last round.
- The documentation says that the tables of a pool still to come of a participant who withdrew are published, as
  forfeits.
- The development requirements name `phil/bench`, which runs the benchmarks.

### Fixed

- The participants of a stage are fixed when its first round is published: a finalist who withdrew was replaced by the
  third, who could be champion without playing.
- In an elimination, the winner is the person at the published table: with the sides swapped by an organiser, the other
  one went on. **Breaking**: `publishRound()` refuses other pairs than those of the bracket.
- A result corrected or settled in an earlier stage changes its standings, never the participants of a stage already
  begun: `Recording::$qualifiers` gives the qualifiers it would have sent on. In a bracket, a result that changes who
  plays a match already played is refused, by `resolve()` and `record()` too, and a match published but not played takes
  its new participant; the tournament is open again when its final is then to play.
- A stage left with fewer participants than the places it sends on no longer blocks the tournament, nor makes reading it
  fail: those who withdrew fill the places left, and forfeit.
- A final both sides forfeit ends the tournament, without a champion; it stayed open for good, and a final corrected
  that way kept its former champion. A stage everyone left ends it too.

## 0.1.0-alpha - 2026-11-26

### Added

- `Tournament`, `Stage` and `Scoring`: a tournament of 2 to 512 participants known by opaque identifiers, 1 to 4 stages
  — Swiss rounds, pools in one or two legs, a single-elimination bracket last —, a scoring in whole numbers, up to 8
  tie-breakers in order, and a published seed.
- `Tournaments`: the service that starts a tournament with its first order, prepares each round with its reasons
  before it is published, publishes it as prepared or seated otherwise, reschedules a round without changing its
  number, gives the standings of a stage or a pool, the bracket, a participant's schedule with rests and foreseen
  rounds, and why two participants meet in a round or do not.
- Results entered once by table: the same result again changes nothing, a contrary one waits for an organiser's
  `resolve()`; `correct()` changes a past result and returns how the standings moved; mission points beside the win.
- `withdraw()`: a participant who withdraws is not paired again, their tables left without a result are forfeits, and
  they never qualify; in a bracket, a walkover.
- `Swiss\SwissPairer`: Swiss rounds by score groups after the FIDE rules taken as a written reference — no rematch and
  no second bye while another pairing avoids them, higher half against lower half, sides alternated, rematches with
  the sides swapped —, exact up to 16 participants, a bounded search above, deterministic.
- `RoundRobin\BergerTable` and `RoundRobin\Pools`: pools by the Berger tables, a rest in each round of an odd pool shown
  in the schedule, a return leg with the sides swapped, and pools filled in a snake by seed.
- `Elimination\Bracket` and `Elimination\BracketState`: a single-elimination bracket by seeds, byes in the first round,
  prepared before the qualifiers of the stage before are known.
- `Tiebreak\Tiebreakers`: `buchholz`, `buchholz-cut-1`, `buchholz-cut-2`, `sonneborn-berger`, `head-to-head`, `wins`,
  `mission-points`, and the tie-breakers an application adds; the ties left broken by the draw of the published seed.
- `Contract\SeedingSource`, `Seeding\FixedSeeding` and `Seeding\RatingSeeding`, which reads the ratings of
  `tilttek/rating`, suggested.
- `Event\TournamentFinished`: the winner and the podium, returned when the tournament ends and again when a correction
  changes the podium.
- `Contract\TournamentStore`, which keeps each tournament at a version, and `Store\InMemoryTournamentStore` for tests.
- The documentation in `doc/`, one file per topic, indexed by the README; property tests and benchmarks of the
  pairings.
- `composer.json`, `phil-dev.php`, `composer-dependency-analyser.php`, `CONTRIBUTING.md`, `SECURITY.md` and
  `CODE_OF_CONDUCT.md`.
