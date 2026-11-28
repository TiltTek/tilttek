<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Event;

/**
 * A table adopted a release of the homebrew, for the first time or in place of another.
 */
final readonly class HomebrewAdopted implements HomebrewEvent
{
    /**
     * @param string $table   the identifier of the table
     * @param int    $release the number of the release adopted
     */
    public function __construct(public string $homebrew, public string $table, public int $release)
    {
    }
}
