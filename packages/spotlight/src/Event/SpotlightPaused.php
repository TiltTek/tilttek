<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Event;

/**
 * The table paused: the scene in progress counts no time until it resumes.
 */
final readonly class SpotlightPaused implements SpotlightEvent
{
    public function __construct(public string $table)
    {
    }
}
