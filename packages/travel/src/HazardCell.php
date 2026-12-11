<?php

declare(strict_types=1);

namespace Tilttek\Travel;

use Tilttek\Travel\Exception\InvalidTravel;

/**
 * A cell of a hazard table: the hazard a marker standing on it brings, if any, and where the marker may go next.
 */
final readonly class HazardCell
{
    public const int MAX_MOVES = 20;

    public string $id;

    public ?string $hazard;

    /** @var list<string> the cells the marker may move to, in the order given */
    public array $targets;

    /** @var list<int> the weight of each target, at the same index */
    public array $weights;

    public int $totalWeight;

    /** @var list<int> the running total of the weights, up to each target */
    private array $thresholds;

    /**
     * @param ?string               $hazard the identifier of a hazard of the rules, or null for a calm cell
     * @param array<array-key, int> $moves  1 to 20 cells the marker may move to, the cell itself included, each with
     *                                      a weight of 1 to 1 000
     */
    public function __construct(string $id, ?string $hazard, array $moves)
    {
        $this->id = Guard::slug($id, 'A cell');
        $this->hazard = null === $hazard ? null : Guard::slug($hazard, 'A hazard');

        if ([] === $moves || \count($moves) > self::MAX_MOVES) {
            throw InvalidTravel::because(\sprintf('A cell moves to 1 to %d cells, not %d.', self::MAX_MOVES, \count($moves)));
        }

        $targets = [];
        $weights = [];
        $thresholds = [];
        $total = 0;

        foreach ($moves as $cell => $weight) {
            // A cell of digits only is an integer key.
            $targets[] = Guard::slug((string) $cell, 'A cell');
            $weights[] = Guard::between($weight, 1, 1_000, 'The weight of a move');
            $total += $weight;
            $thresholds[] = $total;
        }

        $this->targets = $targets;
        $this->weights = $weights;
        $this->thresholds = $thresholds;
        $this->totalWeight = $total;
    }

    /**
     * @param int $roll 1 to the total weight of the moves
     *
     * @return string the cell the roll moves the marker to, the moves counted in the order they are given
     */
    public function moveFor(int $roll): string
    {
        Guard::between($roll, 1, $this->totalWeight, 'The roll of a move');

        // The targets whose running total stays below the roll are passed over: their count is the index landed on.
        return $this->targets[\count(array_filter($this->thresholds, static fn (int $threshold): bool => $threshold < $roll))];
    }
}
