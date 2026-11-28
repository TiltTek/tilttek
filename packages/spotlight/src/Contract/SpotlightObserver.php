<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Contract;

use Tilttek\Spotlight\Event\SpotlightEvent;

/**
 * Told of each fact once the table is kept, by identifiers only.
 */
interface SpotlightObserver
{
    public function notify(SpotlightEvent $event): void;
}
