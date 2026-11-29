<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Event;

use Tilttek\CharacterSheet\Change;

/**
 * Something of a sheet changed: what, but never its value.
 */
final readonly class SheetChanged implements SheetEvent
{
    public function __construct(public string $sheet, public Change $change)
    {
    }
}
