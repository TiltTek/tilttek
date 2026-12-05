<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Event;

/**
 * A panel of a screen was changed in place.
 */
final readonly class PanelChanged implements ScreenEvent
{
    public function __construct(public string $screen, public string $panel)
    {
    }
}
