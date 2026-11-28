<?php

declare(strict_types=1);

namespace Tilttek\TablePresence;

/**
 * The status of the table itself, set by whoever leads it: gathering before the game, playing, paused, or on a break.
 * A short label may go with it, such as "Scene 3" or "Back at 21:00".
 */
enum TableStatus: string
{
    case Gathering = 'gathering';
    case Playing = 'playing';
    case Paused = 'paused';
    case OnBreak = 'on-break';
}
