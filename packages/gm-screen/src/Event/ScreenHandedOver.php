<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Event;

/**
 * A screen was handed over to another game master.
 */
final readonly class ScreenHandedOver implements ScreenEvent
{
    public function __construct(public string $screen, public string $gameMaster)
    {
    }
}
