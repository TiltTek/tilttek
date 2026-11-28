<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Event;

/**
 * A player joined the table, in the last seat.
 */
final readonly class PlayerJoined implements PlayerEvent
{
    public function __construct(public string $table, public string $player)
    {
    }
}
