<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Uniqueness;

use Tilttek\PuzzleBuilder\Exception\InvalidScenario;

/**
 * Knuth's Algorithm X on a board to cover exactly: at each step the cell with the fewest placements left is covered,
 * by each of them in turn. The search stops at its limit of solutions — 2 by default, enough to tell a unique board
 * from an ambiguous one — or of steps, so that a board too large for it answers `Undecided` rather than never.
 */
final readonly class CoverSearch
{
    public const int MAX_STEPS = 10_000_000;

    public const int MAX_SOLUTIONS = 1_000;

    /**
     * @param int $maxSteps the steps a search takes at most, 1 to 10 000 000
     *
     * @throws InvalidScenario when the steps are out of their bounds
     */
    public function __construct(
        public int $maxSteps = 100_000,
    ) {
        if ($maxSteps < 1 || $maxSteps > self::MAX_STEPS) {
            throw InvalidScenario::because(\sprintf('A search takes 1 to %d steps.', self::MAX_STEPS));
        }
    }

    /**
     * @param int $limit the solutions to find before stopping, 1 to 1 000
     *
     * @throws InvalidScenario when the limit is out of its bounds
     */
    public function search(CoverProblem $problem, int $limit = 2): CoverReport
    {
        if ($limit < 1 || $limit > self::MAX_SOLUTIONS) {
            throw InvalidScenario::because(\sprintf('A search stops after 1 to %d solutions.', self::MAX_SOLUTIONS));
        }

        $walk = new CoverWalk($problem, $this->maxSteps, $limit);
        $walk->run();

        $ids = array_map(static fn (Placement $placement): string => $placement->id, $problem->placements);

        return new CoverReport(
            array_map(static function (array $solution) use ($ids): array {
                sort($solution);

                return array_map(static fn (int $place): string => $ids[$place], $solution);
            }, $walk->solutions),
            !$walk->stopped,
            $walk->steps,
        );
    }
}
