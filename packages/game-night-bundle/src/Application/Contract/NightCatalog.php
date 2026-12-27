<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application\Contract;

use Tilttek\GameNight\Exception\NightConflict;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNightBundle\Application\NightQuery;

/**
 * The nights of a query one page at a time, and the removal of a night, which `NightStore` has not.
 */
interface NightCatalog
{
    /**
     * @param int $offset 0 or more
     * @param int $limit  1 or more
     *
     * @return list<GameNight>
     */
    public function page(NightQuery $query, int $offset, int $limit): array;

    public function count(NightQuery $query): int;

    /**
     * Removes the night with its tables, its sign-ups and its votes. No event is raised.
     *
     * @throws NightConflict when the night changed since it was read, or is gone
     */
    public function delete(GameNight $night): void;
}
