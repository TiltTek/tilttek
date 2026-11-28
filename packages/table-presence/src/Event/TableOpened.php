<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Event;

/**
 * A table was opened.
 */
final readonly class TableOpened implements PresenceEvent
{
    public function __construct(public string $table)
    {
    }
}
