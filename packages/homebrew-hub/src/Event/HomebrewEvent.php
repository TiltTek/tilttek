<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Event;

/**
 * A fact of a homebrew, by identifiers only: an application sends a message from it, and reads the rest from the store.
 */
interface HomebrewEvent
{
    /** The identifier of the homebrew. */
    public string $homebrew { get; }
}
