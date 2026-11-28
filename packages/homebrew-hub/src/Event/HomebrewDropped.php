<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Event;

/**
 * A table stopped following the homebrew, and its rules left the table.
 */
final readonly class HomebrewDropped implements HomebrewEvent
{
    /**
     * @param string $table the identifier of the table
     */
    public function __construct(public string $homebrew, public string $table)
    {
    }
}
