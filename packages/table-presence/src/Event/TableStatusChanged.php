<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Event;

use Tilttek\TablePresence\TableStatus;

/**
 * The table's status or its label changed.
 */
final readonly class TableStatusChanged implements PresenceEvent
{
    public function __construct(public string $table, public TableStatus $status)
    {
    }
}
