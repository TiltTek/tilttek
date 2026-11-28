<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Event;

/**
 * A member endorsed the homebrew.
 */
final readonly class HomebrewEndorsed implements HomebrewEvent
{
    /**
     * @param string $member the identifier of the member
     */
    public function __construct(public string $homebrew, public string $member)
    {
    }
}
