<?php

declare(strict_types=1);

namespace Tilttek\Journal\Contract;

use Tilttek\Journal\Event\JournalEventInterface;

/**
 * Told of each fact once it is kept, by identifiers only.
 */
interface JournalObserverInterface
{
    public function notify(JournalEventInterface $event): void;
}
