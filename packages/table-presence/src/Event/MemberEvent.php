<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Event;

/**
 * A fact of one member of a table.
 */
interface MemberEvent extends PresenceEvent
{
    /** The identifier of the member. */
    public string $member { get; }
}
