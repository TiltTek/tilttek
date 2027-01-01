<?php

declare(strict_types=1);

namespace Tilttek\Tournament;

use Tilttek\Tournament\Elimination\Bracket;
use Tilttek\Tournament\Elimination\BracketState;
use Tilttek\Tournament\Elimination\Slot;
use Tilttek\Tournament\Event\TournamentFinished;
use Tilttek\Tournament\Exception\InvalidTournament;
use Tilttek\Tournament\Exception\RoundRefused;
use Tilttek\Tournament\RoundRobin\BergerTable;
use Tilttek\Tournament\RoundRobin\Pools;
use Tilttek\Tournament\Standings\Standing;
use Tilttek\Tournament\Standings\Standings;
use Tilttek\Tournament\Standings\StandingsCalculator;
use Tilttek\Tournament\Swiss\SwissPairer;
use Tilttek\Tournament\Tiebreak\Tiebreakers;

/**
 * What a tournament's state gives, read once for one call: the results that count, the participants of each stage, the
 * stage under way, its next round, its standings and its bracket. It lives as long as the call that made it.
 *
 * @internal
 */
final readonly class Progress
{
    /** @var array<string, Result> the results that count, by the key of the table */
    public array $results;

    /** @var array<string, true> by participant */
    private array $withdrawn;

    public function __construct(
        public TournamentState $state,
        private Tiebreakers $tiebreakers,
        private SwissPairer $swiss,
    ) {
        $this->withdrawn = $state->withdrawnSet();
        $this->results = $this->effective($state);
    }

    /**
     * The next round of the stage under way.
     *
     * @throws RoundRefused when the last round has results missing or conflicts, or the tournament is over
     */
    public function next(): Round
    {
        if ($this->state->isOver()) {
            throw RoundRefused::because('The tournament is over.');
        }

        $last = $this->state->rounds[\count($this->state->rounds) - 1] ?? null;

        if (null !== $last && !$this->isComplete($last)) {
            throw RoundRefused::because(\sprintf('The round %d of the stage %s has results missing or conflicts to settle.', $last->number, $last->stage));
        }

        $conflict = array_key_first($this->state->conflicts);

        if (null !== $conflict) {
            throw RoundRefused::because(\sprintf('The table %s has a conflict to settle.', $conflict));
        }

        [$stage, $index] = $this->current();

        return $this->roundOf($stage, $index) ?? throw RoundRefused::because('The tournament has no round left to play.');
    }

    /**
     * The first stage not over, with its place; the last one once every stage is over.
     *
     * @return array{Stage, int}
     */
    public function current(): array
    {
        $stages = $this->state->tournament->stages;

        foreach ($stages as $index => $stage) {
            if (!$this->isStageOver($stage, $index)) {
                return [$stage, $index];
            }
        }

        $last = \count($stages) - 1;

        return [$stages[$last], $last];
    }

    /**
     * Whether a stage is over. It stays so once the next one has begun, whatever is corrected in it since.
     */
    private function isStageOver(Stage $stage, int $index): bool
    {
        $next = $this->state->tournament->stages[$index + 1] ?? null;

        if (null !== $next && [] !== $this->state->roundsOf($next->id)) {
            return true;
        }

        $participants = $this->participantsOf($index);

        if ([] === $participants) {
            return false;
        }

        return [] === array_diff($participants, $this->state->withdrawn) || $this->isPlayed($stage, $index, $participants);
    }

    /**
     * @param list<string> $participants
     */
    private function isPlayed(Stage $stage, int $index, array $participants): bool
    {
        if (StageFormat::SingleElimination === $stage->format) {
            return $this->bracketState($index)->isDecided();
        }

        $rounds = $this->state->roundsOf($stage->id);
        $expected = StageFormat::Swiss === $stage->format ? $stage->rounds : \count(self::poolRounds($stage, $participants));

        if (\count($rounds) < $expected) {
            return false;
        }

        return array_all($rounds, fn (Round $round): bool => $this->isComplete($round));
    }

    /**
     * Whether every table of the round with two participants has a result that counts.
     */
    private function isComplete(Round $round): bool
    {
        return array_all($round->pairings, fn (Pairing $pairing): bool => $pairing->isBye() || isset($this->results[$round->key($pairing->table)]));
    }

    /**
     * The participants of a stage, in their order: the initial order for the first; for the others, those fixed when its
     * first round was published, or the qualifiers of the stage before until then. None while that one is not over.
     *
     * @return list<string>
     *
     * @throws InvalidTournament when the store lost the participants of a stage begun
     */
    public function participantsOf(int $index): array
    {
        if (0 === $index) {
            return $this->state->order;
        }

        $id = $this->state->tournament->stages[$index]->id ?? '';

        if (isset($this->state->entrants[$id])) {
            return $this->state->entrants[$id];
        }

        if ([] !== $this->state->roundsOf($id)) {
            throw InvalidTournament::because(\sprintf('The participants of the stage %s are missing: TournamentState::$entrants keeps them once its first round is published.', $id));
        }

        $before = $index - 1;
        $previous = $this->state->tournament->stages[$before] ?? null;

        if (null === $previous || !$this->isStageOver($previous, $before)) {
            return [];
        }

        return $this->placesOf($previous, $before);
    }

    /**
     * The rounds of a round robin, the pools played side by side: round n has the tables of round n of each pool,
     * numbered on from one pool to the next.
     *
     * @param list<string> $participants
     *
     * @return list<list<Pairing>>
     */
    public static function poolRounds(Stage $stage, array $participants): array
    {
        $pools = $stage->pools > 1 ? Pools::snake($participants, $stage->pools) : ['' => $participants];
        $rounds = [];

        foreach ($pools as $pool => $members) {
            foreach (BergerTable::rounds($members, $stage->legs, '' === $pool ? null : $pool) as $number => $pairings) {
                foreach ($pairings as $pairing) {
                    $rounds[$number][] = $pairing->at(\count($rounds[$number] ?? []) + 1);
                }
            }
        }

        return array_values($rounds);
    }

    private function recordsOf(Stage $stage, int $index): Records
    {
        return Records::build($this->participantsOf($index), $this->state->roundsOf($stage->id), $this->results, $this->state->tournament->scoring);
    }

    /**
     * The standings of a stage, or of one of its pools. An elimination ranks by the round each participant reached,
     * then by seed.
     *
     * @throws InvalidTournament when the stage has no such pool
     */
    public function standingsOf(Stage $stage, int $index, ?string $pool = null): Standings
    {
        $members = $this->participantsOf($index);
        $records = $this->recordsOf($stage, $index);

        if (StageFormat::SingleElimination === $stage->format) {
            $reached = $this->bracketState($index)->reached();
            $order = array_flip($members);
            $depth = static fn (string $participant): int => $reached[$participant] ?? 0;
            usort($members, static fn (string $a, string $b): int => [$depth($b), $order[$a]] <=> [$depth($a), $order[$b]]);
            $standings = [];

            foreach ($members as $position => $participant) {
                $standings[] = new Standing($participant, $position + 1, $records->points($participant), withdrawn: isset($this->withdrawn[$participant]));
            }

            return new Standings($standings);
        }

        if (null !== $pool) {
            $pools = $stage->pools > 1 ? Pools::snake($members, $stage->pools) : [];
            $members = $pools[$pool] ?? throw InvalidTournament::because(\sprintf('The stage %s has no pool %s.', $stage->id, $pool));
        }

        $calculator = new StandingsCalculator($this->tiebreakers->get($this->state->tournament->tiebreakers), $this->state->tournament->seed);

        return $calculator->compute($members, $records, $this->withdrawn);
    }

    /**
     * The bracket of an elimination stage, from the initial order for the first stage, from the ranks of the stage
     * before for another.
     */
    private function bracketOf(int $index): Bracket
    {
        $previous = $this->state->tournament->stages[$index - 1] ?? null;

        if (null === $previous) {
            return Bracket::seeded(array_map(Slot::participant(...), $this->state->order));
        }

        return Bracket::seeded($this->slotsFrom($previous));
    }

    /**
     * The places a stage gives in the next one, by rank, the pools taken in turn at each rank.
     *
     * @return list<Slot>
     */
    private function slotsFrom(Stage $stage): array
    {
        $slots = [];

        for ($rank = 1; $rank <= $stage->qualifiers; ++$rank) {
            foreach ($this->poolNames($stage) as $from) {
                $slots[] = Slot::qualifier($from, $rank);
            }
        }

        return $slots;
    }

    /**
     * The bracket of an elimination stage filled with the qualifiers known, the results and the withdrawals.
     */
    public function bracketState(int $index): BracketState
    {
        $stage = $this->state->tournament->stages[$index]->id ?? '';
        $previous = $this->state->tournament->stages[$index - 1] ?? null;
        $participants = $this->participantsOf($index);
        $qualifiers = [];

        if (null !== $previous && [] !== $participants) {
            $labels = array_map(static fn (Slot $slot): string => $slot->label(), $this->slotsFrom($previous));
            $qualifiers = array_combine($labels, $participants);
        }

        $results = [];
        $published = [];

        foreach ($this->state->roundsOf($stage) as $round) {
            foreach ($round->pairings as $pairing) {
                $published[$pairing->table] = $pairing;
                $result = $this->results[$round->key($pairing->table)] ?? null;

                if (null !== $result) {
                    $results[$pairing->table] = $result;
                }
            }
        }

        return BracketState::of($this->bracketOf($index), $qualifiers, $results, $this->withdrawn, $published);
    }

    /**
     * The next round of a stage; none when the stage has played them all.
     */
    private function roundOf(Stage $stage, int $index): ?Round
    {
        $number = \count($this->state->roundsOf($stage->id)) + 1;

        if (StageFormat::SingleElimination === $stage->format) {
            $pairings = $this->bracketState($index)->pairings($number);

            return [] === $pairings ? null : new Round($stage->id, $number, $pairings);
        }

        $participants = $this->participantsOf($index);

        if (StageFormat::RoundRobin === $stage->format) {
            $rounds = self::poolRounds($stage, $participants);

            return isset($rounds[$number - 1]) ? new Round($stage->id, $number, $rounds[$number - 1]) : null;
        }

        if ($number > $stage->rounds) {
            return null;
        }

        $active = array_values(array_diff($participants, $this->state->withdrawn));

        return new Round($stage->id, $number, $this->swiss->pair($active, $this->recordsOf($stage, $index)));
    }

    /**
     * The tournament with its podium when its last stage is over and no conflict waits, and the event when the podium is
     * new. A correction that leaves a match of a bracket to play again takes the podium back; the event that ends the
     * tournament again then names the podium it replaces.
     *
     * @return array{TournamentState, list<TournamentFinished>}
     */
    public function settle(): array
    {
        $stages = $this->state->tournament->stages;
        $index = \count($stages) - 1;
        $stage = $stages[$index];

        if ([] !== $this->state->conflicts) {
            return [$this->state, []];
        }

        // A tournament over has told the podium it holds, also in a state kept before `$told` existed.
        $told = $this->state->over ? $this->state->podium : $this->state->told;

        if (!$this->isStageOver($stage, $index)) {
            return [$this->state->with(podium: [], over: false, told: $told), []];
        }

        if (StageFormat::SingleElimination === $stage->format) {
            $podium = $this->bracketState($index)->podium();
        } else {
            $standings = array_filter($this->standingsOf($stage, $index)->standings, static fn (Standing $standing): bool => !$standing->withdrawn);
            $podium = array_map(static fn (Standing $standing): string => $standing->participant, \array_slice($standings, 0, 3));
        }

        if ($this->state->over && $podium === $this->state->podium) {
            return [$this->state, []];
        }

        return [$this->state->with(podium: $podium, over: true, told: $podium), [new TournamentFinished($this->state->tournament->id, $podium[0] ?? null, $podium, $told === $podium ? null : $told)]];
    }

    /**
     * The participants a stage over sends on, in the order of `slotsFrom()`. Those who withdrew come after the others of
     * their pool: they take a place, and forfeit it, only when nobody else is left for it.
     *
     * @param list<string> $staying participants ranked as if they had not withdrawn
     *
     * @return list<string>
     */
    private function placesOf(Stage $stage, int $index, array $staying = []): array
    {
        $ranked = [];

        foreach (array_keys($this->poolNames($stage)) as $pool) {
            $standings = $this->standingsOf($stage, $index, '' === $pool ? null : $pool);
            $left = array_filter($standings->standings, static fn (Standing $standing): bool => $standing->withdrawn && !\in_array($standing->participant, $staying, true));
            $left = array_map(static fn (Standing $standing): string => $standing->participant, $left);
            $ranked[] = [...array_diff($standings->participants(), $left), ...$left];
        }

        $places = [];

        for ($rank = 0; $rank < $stage->qualifiers; ++$rank) {
            foreach ($ranked as $participants) {
                $places[] = $participants[$rank];
            }
        }

        return $places;
    }

    /**
     * The qualifiers the standings of a stage give now, when the next stage began with others; none otherwise. A
     * participant who withdrew since the next stage began keeps their place: the standings did not take it.
     *
     * @return list<string>
     */
    public function qualifiersMissed(Stage $stage, int $index): array
    {
        $next = $this->state->tournament->stages[$index + 1]->id ?? '';
        $entrants = $this->state->entrants[$next] ?? null;

        if (null === $entrants || $entrants === $this->placesOf($stage, $index)) {
            return [];
        }

        $places = $this->placesOf($stage, $index, $entrants);

        return $entrants === $places ? [] : $places;
    }

    /**
     * The name of each pool of a stage as the next stage refers to it, `stage/A`, by letter; the stage itself under an
     * empty key when it has one pool.
     *
     * @return array<string, string>
     */
    private function poolNames(Stage $stage): array
    {
        if (1 === $stage->pools) {
            return ['' => $stage->id];
        }

        $names = [];

        foreach (range('A', 'Z') as $position => $letter) {
            if ($position < $stage->pools) {
                $names[$letter] = $stage->id.'/'.$letter;
            }
        }

        return $names;
    }

    /**
     * The results that count: those kept, and a forfeit for each table left without one where a participant withdrew;
     * a table in conflict has none.
     *
     * @return array<string, Result>
     */
    private function effective(TournamentState $state): array
    {
        $results = array_map(static fn (Submission $submission): Result => $submission->result, $state->results);

        foreach ($state->rounds as $round) {
            foreach ($round->pairings as $pairing) {
                $key = $round->key($pairing->table);

                if (isset($results[$key]) || isset($state->conflicts[$key])) {
                    continue;
                }

                $outcome = $this->forfeitOf($pairing);

                if ($outcome instanceof Outcome) {
                    $results[$key] = new Result($outcome);
                }
            }
        }

        return $results;
    }

    /**
     * The forfeit of a table left without a result, where a participant withdrew; none otherwise, nor for a bye.
     */
    public function forfeitOf(Pairing $pairing): ?Outcome
    {
        return match (true) {
            null === $pairing->second => null,
            isset($this->withdrawn[$pairing->first], $this->withdrawn[$pairing->second]) => Outcome::BothForfeit,
            isset($this->withdrawn[$pairing->first]) => Outcome::FirstForfeits,
            isset($this->withdrawn[$pairing->second]) => Outcome::SecondForfeits,
            default => null,
        };
    }
}
