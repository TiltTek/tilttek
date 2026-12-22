<?php

declare(strict_types=1);

namespace Tilttek\Weather;

/**
 * A condition that never turns into another in one season of one zone, because the season brings none of its
 * neighbours: once there, the weather stays the same until the season or the zone changes.
 */
final readonly class AbsorbingCondition
{
    /**
     * @param list<string> $enteredFrom the other conditions that turn into it: conditions the season does not bring, which a
     *                                  state carries over from another season or zone
     */
    public function __construct(
        public string $zone,
        public string $season,
        public string $condition,
        public array $enteredFrom,
    ) {
    }
}
