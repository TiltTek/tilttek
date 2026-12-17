<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Uniqueness;

use Tilttek\PuzzleBuilder\Exception\InvalidScenario;

/**
 * A board to cover exactly: every cell covered by one placement, never two, and each counted piece used as many times
 * as it is given. A tiling, a pentomino box, a sudoku or a seating plan are all such a problem.
 *
 * Placements of one kind of piece on the same cells are one: the copies of a piece are not told apart.
 */
final readonly class CoverProblem
{
    public const int MAX_CELLS = 2_000;

    public const int MAX_PLACEMENTS = 50_000;

    public const int MAX_COPIES = 1_000;

    /** @var array<string, int> the place of each cell */
    public array $cells;

    /** @var list<Placement> the placements, one of each kind on the same cells */
    public array $placements;

    /** @var list<int> the places of the placements every solution holds */
    public array $forced;

    /** @var array<string, int> the place of each placement by its identifier, a copy by the one it repeats */
    private array $places;

    /**
     * @param list<string>          $cells      the cells of the board, each covered once by a solution
     * @param list<Placement>       $placements every way a piece may be laid
     * @param array<array-key, int> $pieces     how many times each counted kind of piece is used, 1 to 1 000
     *
     * @throws InvalidScenario when the board is empty or too large, a cell or a placement is named twice, a placement
     *                         covers a cell the board does not hold, or a count is out of its bounds
     */
    public function __construct(
        array $cells,
        array $placements,
        public array $pieces = [],
    ) {
        if ([] === $cells || \count($cells) > self::MAX_CELLS) {
            throw InvalidScenario::because(\sprintf('A board holds 1 to %d cells.', self::MAX_CELLS));
        }

        if (\count($placements) > self::MAX_PLACEMENTS) {
            throw InvalidScenario::because(\sprintf('A board has %d placements at most.', self::MAX_PLACEMENTS));
        }

        $board = [];

        foreach ($cells as $cell) {
            Placement::name($cell, 'cell');

            if (isset($board[$cell])) {
                throw InvalidScenario::because(\sprintf('The cell "%s" is named twice.', $cell));
            }

            $board[$cell] = \count($board);
        }

        foreach ($pieces as $piece => $copies) {
            Placement::name((string) $piece, 'piece');

            if ($copies < 1 || $copies > self::MAX_COPIES) {
                throw InvalidScenario::because(\sprintf('A piece is used 1 to %d times.', self::MAX_COPIES));
            }
        }

        $kept = [];
        $places = [];
        $shapes = [];

        foreach ($placements as $placement) {
            if (isset($places[$placement->id])) {
                throw InvalidScenario::because(\sprintf('The placement "%s" is named twice.', $placement->id));
            }

            $covered = [];

            foreach ($placement->cells as $cell) {
                $covered[] = $board[$cell] ?? throw InvalidScenario::because(\sprintf('The placement "%s" covers "%s", which the board does not hold.', $placement->id, $cell));
            }

            sort($covered);
            $shape = $placement->piece.'|'.implode(',', $covered);

            if (!isset($shapes[$shape])) {
                $shapes[$shape] = \count($kept);
                $kept[] = $placement;
            }

            $places[$placement->id] = $shapes[$shape];
        }

        $this->cells = $board;
        $this->placements = $kept;
        $this->places = $places;
        $this->forced = [];
    }

    /**
     * The same board with placements every solution must hold: the clue of a puzzle, to see whether it leaves one
     * solution.
     *
     * @throws InvalidScenario when a placement is unknown, or named twice
     */
    public function with(string ...$placements): self
    {
        $forced = $this->forced;

        foreach ($placements as $id) {
            $place = $this->places[$id] ?? throw InvalidScenario::because(\sprintf('The board has no placement "%s".', $id));

            if (\in_array($place, $forced, true)) {
                throw InvalidScenario::because(\sprintf('The placement "%s" is given twice.', $id));
            }

            $forced[] = $place;
        }

        return clone($this, ['forced' => $forced]);
    }
}
