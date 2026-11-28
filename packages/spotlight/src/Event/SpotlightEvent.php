<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Event;

/**
 * A fact of a table, by identifiers only: an application sends a message from it, and reads the rest from the store.
 */
interface SpotlightEvent
{
    /** The identifier of the table. */
    public string $table { get; }
}
