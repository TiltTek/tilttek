<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Event;

/**
 * A fact of a screen, by identifiers only: an application sends a message from it, and reads the rest from the store.
 */
interface ScreenEvent
{
    /** The identifier of the screen. */
    public string $screen { get; }
}
