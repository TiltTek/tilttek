<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Event;

/**
 * A table was opened: its spotlight starts with no one holding the scene.
 */
final readonly class TableOpened implements SpotlightEvent
{
    public function __construct(public string $table)
    {
    }
}
