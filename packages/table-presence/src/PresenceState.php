<?php

declare(strict_types=1);

namespace Tilttek\TablePresence;

/**
 * A member's presence as one viewer sees it: online, away, on a break, or offline — offline also when the member is
 * hidden from that viewer.
 */
enum PresenceState: string
{
    case Online = 'online';
    case Away = 'away';
    case OnBreak = 'on-break';
    case Offline = 'offline';
}
