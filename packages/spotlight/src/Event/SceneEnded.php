<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Event;

/**
 * A player's scene ended: the scene went to another player or to no one, the player left, or the table closed.
 */
final readonly class SceneEnded implements PlayerEvent
{
    /**
     * @param int $millis the milliseconds the scene counted, its pauses left out
     */
    public function __construct(public string $table, public string $player, public int $millis)
    {
    }
}
