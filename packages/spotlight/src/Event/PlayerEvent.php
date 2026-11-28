<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Event;

/**
 * A fact of one player of a table.
 */
interface PlayerEvent extends SpotlightEvent
{
    /** The identifier of the player. */
    public string $player { get; }
}
