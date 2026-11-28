<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Event;

/**
 * A table was closed: the scene in progress was ended, and the table changes no more.
 */
final readonly class TableClosed implements SpotlightEvent
{
    public function __construct(public string $table)
    {
    }
}
