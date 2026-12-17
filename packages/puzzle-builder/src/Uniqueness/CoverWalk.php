<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Uniqueness;

/**
 * One run of `CoverSearch`, and the state it changes and restores as it goes down and back up.
 *
 * @internal
 */
final class CoverWalk
{
    /** @var list<list<int>> */
    public array $solutions = [];

    public int $steps = 0;

    public bool $stopped = false;

    /** @var array<int, list<int>> the placements of each cell */
    private array $byCell = [];

    /** @var list<list<int>> the cells of each placement */
    private array $cellsOf = [];

    /** @var list<string|null> */
    private array $pieceOf = [];

    /** @var array<int, true> the cells covered so far */
    private array $covered = [];

    /** @var array<int, int> for each placement, how many of its cells are covered already */
    private array $blocked = [];

    /** @var array<array-key, int> the copies of each counted piece still to lay */
    private array $left;

    /** @var list<int> */
    private array $chosen = [];

    public function __construct(
        private readonly CoverProblem $problem,
        private readonly int $maxSteps,
        private readonly int $limit,
    ) {
        $this->byCell = array_fill(0, \count($problem->cells), []);

        foreach ($problem->placements as $place => $placement) {
            $cells = array_map(static fn (string $cell): int => $problem->cells[$cell], $placement->cells);
            $this->cellsOf[] = $cells;
            $this->pieceOf[] = $placement->piece;
            $this->blocked[] = 0;

            foreach ($cells as $cell) {
                $this->byCell[$cell][] = $place;
            }
        }

        $this->left = $problem->pieces;
    }

    public function run(): void
    {
        foreach ($this->problem->forced as $place) {
            if (!$this->available($place)) {
                return;
            }

            $this->choose($place, 1);
        }

        $this->walk();
    }

    private function walk(): void
    {
        if ($this->steps >= $this->maxSteps) {
            $this->stopped = true;

            return;
        }

        ++$this->steps;
        $options = null;

        foreach ($this->byCell as $cell => $placements) {
            if ($this->covered[$cell] ?? false) {
                continue;
            }

            $open = array_filter($placements, $this->available(...));

            if (null === $options || \count($open) < \count($options)) {
                $options = $open;
            }
        }

        if (null === $options) {
            $this->found();

            return;
        }

        foreach ($options as $place) {
            $this->choose($place, 1);
            $this->walk();
            $this->choose($place, -1);

            if ($this->stopped) {
                return;
            }
        }
    }

    private function found(): void
    {
        if ([] !== array_filter($this->left, static fn (int $copies): bool => $copies > 0)) {
            return;
        }

        $this->solutions[] = $this->chosen;
        $this->stopped = \count($this->solutions) >= $this->limit;
    }

    private function available(int $place): bool
    {
        $piece = $this->pieceOf[$place];

        return $this->blocked[$place] < 1 && (null === $piece || !isset($this->left[$piece]) || $this->left[$piece] > 0);
    }

    /**
     * Lays a placement with `1`, takes it back with `-1`.
     */
    private function choose(int $place, int $way): void
    {
        foreach ($this->cellsOf[$place] as $cell) {
            if (1 === $way) {
                $this->covered[$cell] = true;
            } else {
                unset($this->covered[$cell]);
            }

            foreach ($this->byCell[$cell] as $other) {
                $this->blocked[$other] += $way;
            }
        }

        $piece = $this->pieceOf[$place];

        if (null !== $piece && isset($this->left[$piece])) {
            $this->left[$piece] -= $way;
        }

        if (1 === $way) {
            $this->chosen[] = $place;
        } else {
            array_pop($this->chosen);
        }
    }
}
