<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Contract;

use Tilttek\HomebrewHub\Event\HomebrewEvent;

/**
 * Told of each fact once it is kept, by identifiers only.
 */
interface HomebrewObserver
{
    public function notify(HomebrewEvent $event): void;
}
