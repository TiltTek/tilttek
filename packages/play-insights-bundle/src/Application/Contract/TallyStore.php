<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Application\Contract;

use Tilttek\PlayInsightsBundle\Domain\Tally;
use Tilttek\PlayInsightsBundle\Domain\TallyKey;
use Tilttek\PlayInsightsBundle\Domain\TallyKind;

/**
 * The counts, one per key and day: nothing else is kept, neither who played nor in which session.
 */
interface TallyStore
{
    /**
     * Adds to the count of the key on the day, written `Y-m-d`; two requests that add at once both count.
     */
    public function add(TallyKey $key, string $day, int $count): void;

    /**
     * The counts of a kind from the first day to the last, both included, by day, name, part and outcome.
     *
     * @return list<Tally>
     */
    public function between(TallyKind $kind, string $firstDay, string $lastDay): array;
}
