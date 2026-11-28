<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Event;

/**
 * A fact of a table, by identifiers only: an application sends a message from it, and reads the rest from the store
 * through the view of each viewer, which hides what a viewer may not see.
 */
interface PresenceEvent
{
    /** The identifier of the table. */
    public string $table { get; }
}
