<?php

declare(strict_types=1);

namespace Tilttek\Quests\Reward;

use Phil\Resource\ResourceReference;

/**
 * Shares a fixed number of whole units in proportion to weights, by the largest remainder method (Hamilton): each
 * member first receives the whole part of their exact share, then the units left go one each to the largest
 * remainders, ties broken in the order the weights are given. Five, three and two for seven units give 3.5, 2.1 and
 * 1.4: 3, 2 and 1, and the seventh to the largest remainder, 4, 2 and 1.
 *
 * Without any weight, the units are shared equally. Weights so large that the units times their sum could overflow an
 * integer are first divided by the same factor.
 */
final class LargestRemainder
{
    private function __construct()
    {
    }

    /**
     * @param list<array{member: ResourceReference, weight: int, ...}> $weights in the order that breaks a tie, each
     *                                                                          weight 0 or more; other keys are ignored
     *
     * @return list<Share> in the order of the weights
     */
    public static function share(int $units, array $weights): array
    {
        if ([] === $weights) {
            return [];
        }

        $bound = intdiv(\PHP_INT_MAX, max(1, $units));
        $largest = max(array_column($weights, 'weight'));
        $each = intdiv($bound, \count($weights));

        // Kept under the bound one by one, the weights add up and multiply by the units without overflowing.
        if ($largest > $each) {
            $factor = intdiv($largest, $each) + 1;
            $weights = array_map(static fn (array $weight): array => ['member' => $weight['member'], 'weight' => intdiv($weight['weight'], $factor)], $weights);
        }

        $total = array_sum(array_column($weights, 'weight'));

        if (0 === $total) {
            $weights = array_map(static fn (array $weight): array => ['member' => $weight['member'], 'weight' => 1], $weights);
            $total = \count($weights);
        }

        $shares = array_map(static fn (array $weight): Share => new Share($weight['member'], intdiv($units * $weight['weight'], $total), $units * $weight['weight'], $total), $weights);
        $left = $units - array_sum(array_map(static fn (Share $share): int => $share->amount, $shares));
        $order = array_keys($shares);
        // A stable sort: equal remainders keep the order of the weights, which is the tie-break.
        usort($order, static fn (int $a, int $b): int => $shares[$b]->remainder() <=> $shares[$a]->remainder());

        $extra = array_flip(\array_slice($order, 0, $left));

        return array_map(
            static fn (Share $share, int $index): Share => isset($extra[$index]) ? new Share($share->member, $share->amount + 1, $share->numerator, $share->denominator, true) : $share,
            $shares,
            array_keys($shares),
        );
    }
}
