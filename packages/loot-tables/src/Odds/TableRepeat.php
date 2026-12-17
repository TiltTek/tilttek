<?php

declare(strict_types=1);

namespace Tilttek\LootTables\Odds;

/**
 * One table of a box as a purchase rolls it: its odds, how many times it is rolled over the boxes bought, and the
 * chance that the same object comes back among those rolls.
 */
final readonly class TableRepeat
{
    public function __construct(
        public TableOdds $odds,
        public int $draws,
        public float $chance,
    ) {
    }
}
