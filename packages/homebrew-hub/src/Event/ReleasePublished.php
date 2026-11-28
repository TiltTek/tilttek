<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Event;

/**
 * A release of the homebrew was published; release 1 when the homebrew is new.
 */
final readonly class ReleasePublished implements HomebrewEvent
{
    /**
     * @param int $release the number of the release
     */
    public function __construct(public string $homebrew, public int $release)
    {
    }
}
