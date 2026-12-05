<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Event;

/**
 * A screen of a campaign was deleted.
 */
final readonly class ScreenDeleted implements ScreenEvent
{
    public function __construct(public string $screen, public string $campaign)
    {
    }
}
