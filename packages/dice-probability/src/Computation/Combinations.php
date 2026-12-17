<?php

declare(strict_types=1);

namespace Tilttek\DiceProbability\Computation;

use Tilttek\DiceProbability\Combination;
use Tilttek\DiceProbability\Exact\Natural;

/**
 * The sorted multisets of a set of dice whose faces add up to a total, each with the number of rolls that give it:
 * the arrangements of its faces times the weight of each face.
 *
 * @internal
 */
final class Combinations
{
    private function __construct()
    {
    }

    /**
     * @return list<Combination> in ascending order of their faces
     *
     * @throws TooLarge when the multisets go past the budget
     */
    public static function totalling(Weights $die, int $count, int $total, Budget $budget): array
    {
        $combinations = [];
        self::walk(array_keys($die->weights), $die->weights, 0, $count, [], Natural::one(), Multisets::binomials($count, $budget), $total, $budget, $combinations);

        return $combinations;
    }

    /**
     * @param list<int>                       $values
     * @param array<int, Natural>             $weights
     * @param list<int>                       $faces
     * @param array<int, array<int, Natural>> $binomials
     * @param list<Combination>               $combinations
     */
    private static function walk(array $values, array $weights, int $index, int $left, array $faces, Natural $ways, array $binomials, int $total, Budget $budget, array &$combinations): void
    {
        $value = $values[$index];
        $last = $index === \count($values) - 1;

        // The last value takes the dice that are left; the others, from all of them down to none, so that the faces
        // come out in ascending order.
        for ($dice = $left; $dice >= ($last ? $left : 0); --$dice) {
            $budget->spendOn(2, $ways, $weights[$value]);
            $shown = array_pad($faces, \count($faces) + $dice, $value);
            // Which of the dice left show this value, each in as many ways as the face weighs.
            $arranged = $ways->multiply($binomials[$left][$dice])->multiply($weights[$value]->power($dice));

            if (!$last) {
                self::walk($values, $weights, $index + 1, $left - $dice, $shown, $arranged, $binomials, $total, $budget, $combinations);
            } elseif (array_sum($shown) === $total) {
                $combinations[] = new Combination($shown, $arranged);
            }
        }
    }
}
