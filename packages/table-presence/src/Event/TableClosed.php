<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Event;

/**
 * A table was closed: no one is at it any more, and it changes no more.
 */
final readonly class TableClosed implements PresenceEvent
{
    public function __construct(public string $table)
    {
    }
}
