<?php

declare(strict_types=1);

namespace Tilttek\PuzzleBuilder\Uniqueness;

use Tilttek\PuzzleBuilder\Exception\InvalidScenario;

/**
 * One way to lay a piece on the board: the cells it covers, and the kind of piece it is. Two copies of one piece are
 * one kind, so that swapping them gives no other solution.
 */
final readonly class Placement
{
    /** The longest identifier, of a placement, a cell or a piece, in bytes. */
    public const int MAX_NAME = 64;

    /** @var non-empty-list<string> */
    public array $cells;

    /**
     * @param string       $id    how a solution names it, as `h-a1` for a horizontal domino on `a1`
     * @param list<string> $cells the cells it covers, each once
     * @param string|null  $piece its kind of piece, counted against `CoverProblem::$pieces`; null for a piece without
     *                            a count
     *
     * @throws InvalidScenario when a name is empty or too long, or the cells are none or named twice
     */
    public function __construct(
        public string $id,
        array $cells,
        public ?string $piece = null,
    ) {
        self::name($id, 'placement');

        if (null !== $piece) {
            self::name($piece, 'piece');
        }

        if ([] === $cells) {
            throw InvalidScenario::because(\sprintf('The placement "%s" covers 1 cell at least.', $id));
        }

        foreach ($cells as $cell) {
            self::name($cell, 'cell');
        }

        if (\count(array_unique($cells)) !== \count($cells)) {
            throw InvalidScenario::because(\sprintf('The placement "%s" covers a cell twice.', $id));
        }

        $this->cells = $cells;
    }

    /**
     * @throws InvalidScenario when the name is empty or longer than `MAX_NAME` bytes
     */
    public static function name(string $name, string $of): void
    {
        if ('' === $name || \strlen($name) > self::MAX_NAME) {
            throw InvalidScenario::because(\sprintf('The name of a %s holds 1 to %d bytes.', $of, self::MAX_NAME));
        }
    }
}
