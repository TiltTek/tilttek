<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Event;

/**
 * The table resumed: the scene in progress counts time again.
 */
final readonly class SpotlightResumed implements SpotlightEvent
{
    public function __construct(public string $table)
    {
    }
}
