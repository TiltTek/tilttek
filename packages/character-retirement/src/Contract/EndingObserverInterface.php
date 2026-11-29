<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Contract;

use Tilttek\CharacterRetirement\Event\EndingEventInterface;

/**
 * Told of each fact once the ending is kept, by identifiers only.
 */
interface EndingObserverInterface
{
    public function notify(EndingEventInterface $event): void;
}
