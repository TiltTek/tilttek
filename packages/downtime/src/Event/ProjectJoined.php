<?php

declare(strict_types=1);

namespace Tilttek\Downtime\Event;

/**
 * A character joined a shared project.
 */
final readonly class ProjectJoined implements DowntimeEvent
{
    public function __construct(public string $entry, public string $campaign, public string $character)
    {
    }
}
