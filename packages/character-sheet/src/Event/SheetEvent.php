<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Event;

/**
 * A fact of a sheet, by identifiers only: an application sends a message from it, and reads the rest from the store.
 */
interface SheetEvent
{
    /** The identifier of the sheet. */
    public string $sheet { get; }
}
