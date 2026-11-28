<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Event;

/**
 * A player left the table, with their count.
 */
final readonly class PlayerLeft implements PlayerEvent
{
    public function __construct(public string $table, public string $player)
    {
    }
}
