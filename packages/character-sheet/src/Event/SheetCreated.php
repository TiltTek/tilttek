<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Event;

/**
 * A sheet was created for its owner.
 */
final readonly class SheetCreated implements SheetEvent
{
    public function __construct(public string $sheet, public string $owner)
    {
    }
}
