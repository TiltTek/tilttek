<?php

declare(strict_types=1);

namespace Tilttek\Progression\Contract;

use Tilttek\Activity\Activity;

/**
 * When an activity's day starts for its member, in minutes after midnight in their timezone: a day that ends at 04:00
 * counts the game finished at 01:00 for the evening before. Read from the activity itself, a rebuild gives the same
 * days.
 */
interface DayStartResolver
{
    /**
     * The minutes after midnight, from 0 to 1439.
     */
    public function dayStartFor(Activity $activity): int;
}
