<?php

declare(strict_types=1);

namespace Tilttek\WestMarches;

/**
 * Where an outing stands on the board: proposed by players, scheduled once a game master takes it, then played, with
 * its report, or cancelled.
 */
enum OutingStatus: string
{
    case Proposed = 'proposed';
    case Scheduled = 'scheduled';
    case Played = 'played';
    case Cancelled = 'cancelled';

    /** Still on the board: characters may sign up or withdraw. */
    public function isOpen(): bool
    {
        return self::Proposed === $this || self::Scheduled === $this;
    }
}
