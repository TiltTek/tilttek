<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Event;

/**
 * A player lowered their hand: they no longer wait for the scene.
 */
final readonly class HandLowered implements PlayerEvent
{
    public function __construct(public string $table, public string $player)
    {
    }
}
