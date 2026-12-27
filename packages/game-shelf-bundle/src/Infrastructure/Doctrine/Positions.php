<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Doctrine;

/**
 * The positions that keep a list in its order while they change the fewest rows: a wish moved by one place changes two.
 *
 * @internal
 */
final class Positions
{
    private function __construct()
    {
    }

    /**
     * What stays on the list shares the positions it had, in the new order; what is new goes after them all. The list is
     * numbered again when something new comes before what stays.
     *
     * @param array<string, int> $kept  the positions kept so far, by key
     * @param list<string>       $order the keys in their new order
     *
     * @return array<string, int> by key
     */
    public static function of(array $kept, array $order): array
    {
        $free = array_intersect_key($kept, array_flip($order));
        sort($free);
        $next = [] === $kept ? 1 : max($kept) + 1;
        $positions = [];
        $added = false;
        $taken = 0;

        foreach ($order as $key) {
            if (!isset($kept[$key])) {
                $positions[$key] = $next++;
                $added = true;

                continue;
            }

            if ($added) {
                return array_combine($order, range(1, \count($order)));
            }

            $positions[$key] = $free[$taken++];
        }

        return $positions;
    }
}
