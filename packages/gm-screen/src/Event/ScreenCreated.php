<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Event;

/**
 * A screen was created for a campaign.
 */
final readonly class ScreenCreated implements ScreenEvent
{
    public function __construct(public string $screen, public string $campaign)
    {
    }
}
