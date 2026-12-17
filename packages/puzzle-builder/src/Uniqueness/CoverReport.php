<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Uniqueness;

/**
 * The solutions a search found, and whether it ran to its end.
 */
final readonly class CoverReport
{
    public Outcome $outcome;

    /**
     * @param list<list<string>> $solutions the identifiers of the placements of each solution found, in the order of
     *                                      the board
     * @param bool               $complete  whether every possibility was tried, rather than the search stopped at its
     *                                      limit of solutions or of steps
     * @param int                $steps     the steps the search took
     */
    public function __construct(
        public array $solutions,
        public bool $complete,
        public int $steps,
    ) {
        $this->outcome = match (true) {
            \count($solutions) > 1 => Outcome::Ambiguous,
            !$complete => Outcome::Undecided,
            [] === $solutions => Outcome::Impossible,
            default => Outcome::Unique,
        };
    }
}
