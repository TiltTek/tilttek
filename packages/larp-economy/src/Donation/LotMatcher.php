<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy\Donation;

use Tilttek\LarpEconomy\Exception\InvalidLarpEconomy;

/**
 * Finds the pledges that make a quantity exactly, taking whole lots from each — any number of units from a divisible
 * one —: six ribbons from a bag of four and two bags of three are the two bags of three. Among the exact counts it
 * takes from the fewest pledges, then as much as it can from the oldest pledge, then from the next oldest, and so on.
 *
 * It reads one row of the fewest pledges per remaining quantity for each pledge, from the newest: a sliding window per
 * remainder of the lot size makes each row cost the quantity, never the lots, and each row is kept in 2 bytes per
 * quantity to walk back from the oldest. 200 pledges and 10 000 units at most.
 */
final class LotMatcher
{
    public const int MAX_PLEDGES = 200;

    private const int NONE = 0xFFFF;

    /**
     * The match of the quantity, or null when no choice of whole lots makes it exactly. The pledges are ordered by the
     * moment they were offered, then by identifier; their state is not read.
     */
    public function match(int $quantity, Pledge ...$pledges): ?LotMatch
    {
        if ($quantity < 1 || $quantity > Need::MAX_QUANTITY) {
            throw InvalidLarpEconomy::because(\sprintf('A match makes 1 to %d units; %d is not one.', Need::MAX_QUANTITY, $quantity));
        }

        $count = \count($pledges);

        if ($count > self::MAX_PLEDGES) {
            throw InvalidLarpEconomy::because(\sprintf('A match reads at most %d pledges; %d are given.', self::MAX_PLEDGES, $count));
        }

        usort($pledges, Pledge::olderFirst(...));
        $seen = [];

        foreach ($pledges as $pledge) {
            if (isset($seen[$pledge->id])) {
                throw InvalidLarpEconomy::because(\sprintf('A match reads each pledge once; "%s" is given twice.', $pledge->id));
            }

            $seen[$pledge->id] = $pledge->id;
        }

        $rows = $this->rows($quantity, $pledges);
        $fewest = $this->at($rows[0], $quantity);

        if (self::NONE === $fewest) {
            return null;
        }

        $allocations = [];
        $remaining = $quantity;

        foreach ($pledges as $index => $pledge) {
            [$unit, $most] = $this->lots($pledge);

            for ($taken = min($most, intdiv($remaining, $unit)); $taken > 0; --$taken) {
                if ($this->at($rows[$index + 1], $remaining - $taken * $unit) === $fewest - 1) {
                    $allocations[] = new Allocation($pledge->id, $taken * $unit);
                    $remaining -= $taken * $unit;
                    --$fewest;

                    break;
                }
            }
        }

        return new LotMatch($quantity, $allocations);
    }

    /**
     * For each pledge, from the newest, the fewest pledges among it and the newer ones that make each quantity.
     *
     * @param list<Pledge> $pledges
     *
     * @return array<int, string>
     */
    private function rows(int $quantity, array $pledges): array
    {
        $previous = array_fill(0, $quantity + 1, self::NONE);
        $previous[0] = 0;
        $rows = [\count($pledges) => pack('v*', ...$previous)];

        for ($index = \count($pledges) - 1; $index >= 0; --$index) {
            [$unit, $most] = $this->lots($pledges[$index]);
            $current = $previous;

            for ($remainder = 0; $remainder < $unit && $remainder <= $quantity; ++$remainder) {
                // The window of the last quantities of the remainder, by their fewest pledges ascending, from `head`
                // to `tail`: the head is the best of the last lots of the pledge.
                $positions = [];
                $values = [];
                $head = 0;
                $tail = 0;

                for ($at = $remainder + $unit; $at <= $quantity; $at += $unit) {
                    $value = $previous[$at - $unit];

                    while ($tail > $head && $values[$tail - 1] >= $value) {
                        --$tail;
                    }

                    $positions[$tail] = $at - $unit;
                    $values[$tail] = $value;
                    ++$tail;

                    if ($positions[$head] < $at - $most * $unit) {
                        ++$head;
                    }

                    $current[$at] = min($current[$at], $values[$head] + 1);
                }
            }

            $rows[$index] = pack('v*', ...$current);
            $previous = $current;
        }

        return $rows;
    }

    /**
     * The unit a pledge is taken by, and how many of them it gives.
     *
     * @return array{int, int}
     */
    private function lots(Pledge $pledge): array
    {
        return $pledge->divisible ? [1, $pledge->units()] : [$pledge->lotSize, $pledge->lots];
    }

    private function at(string $row, int $quantity): int
    {
        return \ord($row[2 * $quantity]) | (\ord($row[2 * $quantity + 1]) << 8);
    }
}
