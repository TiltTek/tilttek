<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Event;

/**
 * A new homebrew was made from a release of another one; `ReleasePublished` of its release 1 follows.
 */
final readonly class HomebrewRemixed implements HomebrewEvent
{
    /**
     * @param string $source        the identifier of the homebrew remixed
     * @param int    $sourceRelease the number of the release remixed
     */
    public function __construct(public string $homebrew, public string $source, public int $sourceRelease)
    {
    }
}
