<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Event;

/**
 * A sheet was erased, with its equipment and the fields of every campaign.
 */
final readonly class SheetDeleted implements SheetEvent
{
    public function __construct(public string $sheet)
    {
    }
}
