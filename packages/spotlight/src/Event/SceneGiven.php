<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Event;

/**
 * A player was given the scene: their time counts.
 */
final readonly class SceneGiven implements PlayerEvent
{
    public function __construct(public string $table, public string $player)
    {
    }
}
