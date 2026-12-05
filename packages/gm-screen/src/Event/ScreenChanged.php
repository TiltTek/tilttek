<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Event;

/**
 * The game master changed the title or the panels of a screen as a whole.
 */
final readonly class ScreenChanged implements ScreenEvent
{
    public function __construct(public string $screen)
    {
    }
}
