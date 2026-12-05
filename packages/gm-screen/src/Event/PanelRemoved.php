<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Event;

/**
 * A panel was removed from a screen.
 */
final readonly class PanelRemoved implements ScreenEvent
{
    public function __construct(public string $screen, public string $panel)
    {
    }
}
