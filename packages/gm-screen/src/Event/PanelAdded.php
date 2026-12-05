<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Event;

/**
 * A panel was added to a screen.
 */
final readonly class PanelAdded implements ScreenEvent
{
    public function __construct(public string $screen, public string $panel)
    {
    }
}
