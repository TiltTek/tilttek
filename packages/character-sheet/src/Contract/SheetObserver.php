<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Contract;

use Tilttek\CharacterSheet\Event\SheetEvent;

/**
 * Told of each fact once the sheet is kept, by identifiers only.
 */
interface SheetObserver
{
    public function notify(SheetEvent $event): void;
}
