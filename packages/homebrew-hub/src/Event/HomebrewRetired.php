<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Event;

/**
 * The author retired the homebrew: no table adopts it any more, and no one remixes it.
 */
final readonly class HomebrewRetired implements HomebrewEvent
{
    public function __construct(public string $homebrew)
    {
    }
}
