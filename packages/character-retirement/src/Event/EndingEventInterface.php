<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Event;

/**
 * A fact of an ending, by identifiers only: an application sends a message from it, and reads the rest from the store.
 */
interface EndingEventInterface
{
    /** The identifier of the ending. */
    public string $ending { get; }

    /** The identifier of the character sheet. */
    public string $sheet { get; }
}
