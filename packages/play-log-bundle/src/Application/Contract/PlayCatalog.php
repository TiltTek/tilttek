<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Application\Contract;

use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\PlayQuery;

/**
 * The plays of a query one page at a time, in the order of `PlayStore`.
 */
interface PlayCatalog
{
    /**
     * @param int $offset 0 or more
     * @param int $limit  1 or more
     *
     * @return list<Play>
     */
    public function page(PlayQuery $query, int $offset, int $limit): array;

    public function count(PlayQuery $query): int;
}
