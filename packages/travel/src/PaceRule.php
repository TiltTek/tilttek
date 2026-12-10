<?php

declare(strict_types=1);

namespace Tilttek\Travel;

/**
 * What a pace does to each stage: how fast the group goes, how tired it gets, how likely a hazard is.
 */
final readonly class PaceRule
{
    public int $speedPercent;

    public int $fatigue;

    public int $hazardChance;

    /**
     * @param int $speedPercent 10 to 400, of the transport's speed
     * @param int $fatigue      -9 to 9 points per stage; below zero, the group recovers
     * @param int $hazardChance -100 to 100 points added to the chance of a hazard
     */
    public function __construct(int $speedPercent, int $fatigue = 0, int $hazardChance = 0)
    {
        $this->speedPercent = Guard::between($speedPercent, 10, 400, 'The speed of a pace, in percent');
        $this->fatigue = Guard::between($fatigue, -TravelRules::MAX_FATIGUE, TravelRules::MAX_FATIGUE, 'The fatigue of a pace');
        $this->hazardChance = Guard::between($hazardChance, -100, 100, 'The hazard chance of a pace');
    }
}
