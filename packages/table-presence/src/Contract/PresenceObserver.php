<?php

declare(strict_types=1);

namespace Tilttek\TablePresence\Contract;

use Tilttek\TablePresence\Event\PresenceEvent;

/**
 * Told of each fact once the table is kept, by identifiers only.
 */
interface PresenceObserver
{
    public function notify(PresenceEvent $event): void;
}
