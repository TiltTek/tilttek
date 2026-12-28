<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacter;

use Tilttek\RandomCharacter\Exception\InvalidRules;

/**
 * The attribute values a character buys: a budget of points, and what each value costs in all.
 *
 * A cost is counted from zero, not from the value before: `[8 => 0, 9 => 1, … 15 => 9]`. Going from a value to the next
 * one costs the difference. A low value may cost less than nothing, for a system that gives points back for it.
 */
final readonly class PointBuy
{
    /** The fewest values of a table. */
    public const int MIN_VALUES = 2;

    /** The most values of a table. */
    public const int MAX_VALUES = 64;

    /** @var non-empty-array<int, int> the cost of each value, from the lowest value to the highest */
    public array $costs;

    /** The lowest value of the table, which every attribute starts from. */
    public int $lowest;

    /** The highest value of the table. */
    public int $highest;

    /**
     * @param int             $budget the points of a character
     * @param array<int, int> $costs  the total cost of each value allowed, by value, in any order
     *
     * @throws InvalidRules
     */
    public function __construct(public int $budget, array $costs)
    {
        if (\count($costs) < self::MIN_VALUES || \count($costs) > self::MAX_VALUES) {
            throw InvalidRules::because(\sprintf('The costs give %d to %d values.', self::MIN_VALUES, self::MAX_VALUES));
        }

        ksort($costs);
        $lowest = array_key_first($costs);
        $highest = array_key_last($costs);

        foreach ([$budget, $lowest, $highest, ...array_values($costs)] as $number) {
            if ($number < -Stats::MAX_VALUE || $number > Stats::MAX_VALUE) {
                throw InvalidRules::because(\sprintf('The budget, the values and their costs lie from %d to %d.', -Stats::MAX_VALUE, Stats::MAX_VALUE));
            }
        }

        $before = null;

        foreach ($costs as $value => $cost) {
            if (null !== $before && $value !== $before + 1) {
                throw InvalidRules::because(\sprintf('The costs skip the value %d.', $before + 1));
            }

            if (null !== $before && $cost < $costs[$before]) {
                throw InvalidRules::because(\sprintf('The value %d costs less than the value %d.', $value, $before));
            }

            $before = $value;
        }

        $this->costs = $costs;
        $this->lowest = $lowest;
        $this->highest = $highest;
    }

    /**
     * The points it takes to go from a value to the next one, or null at the highest value.
     *
     * @throws InvalidRules when the table does not give the value
     */
    public function step(int $value): ?int
    {
        $cost = $this->cost($value);

        return $value === $this->highest ? null : $this->cost($value + 1) - $cost;
    }

    /**
     * The points the values cost together.
     *
     * @param array<array-key, int> $values one per attribute
     *
     * @throws InvalidRules when the table does not give one of the values
     */
    public function spent(array $values): int
    {
        $spent = 0;

        foreach ($values as $value) {
            $spent += $this->cost($value);
        }

        return $spent;
    }

    /**
     * The points left once the values are bought: below zero when they cost more than the budget, as those of a
     * character changed by hand may.
     *
     * @param array<array-key, int> $values one per attribute
     *
     * @throws InvalidRules when the table does not give one of the values
     */
    public function left(array $values): int
    {
        return $this->budget - $this->spent($values);
    }

    /**
     * @throws InvalidRules
     */
    private function cost(int $value): int
    {
        return $this->costs[$value] ?? throw InvalidRules::because(\sprintf('The value %d has no cost: the values go from %d to %d.', $value, $this->lowest, $this->highest));
    }
}
