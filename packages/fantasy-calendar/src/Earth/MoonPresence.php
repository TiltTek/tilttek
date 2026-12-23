<?php

declare(strict_types=1);

namespace Tilttek\FantasyCalendar\Earth;

/**
 * Where the moon stays during a day.
 */
enum MoonPresence: string
{
    /**
     * It rises, sets or does both.
     */
    case CrossesHorizon = 'crosses-horizon';

    /**
     * Above the horizon from one midnight to the next.
     */
    case AlwaysUp = 'always-up';

    /**
     * Below the horizon from one midnight to the next.
     */
    case AlwaysDown = 'always-down';
}
