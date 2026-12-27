<?php

declare(strict_types=1);

namespace Tilttek\Downtime\Event;

/**
 * A character left a shared project; the days it spent stay in it.
 */
final readonly class ProjectLeft implements DowntimeEvent
{
    public function __construct(public string $entry, public string $campaign, public string $character)
    {
    }
}
