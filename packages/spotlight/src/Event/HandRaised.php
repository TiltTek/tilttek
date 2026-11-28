<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Event;

/**
 * A player raised their hand: they wait for the scene, at the end of the queue.
 */
final readonly class HandRaised implements PlayerEvent
{
    public function __construct(public string $table, public string $player)
    {
    }
}
