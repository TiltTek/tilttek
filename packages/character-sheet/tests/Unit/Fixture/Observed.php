<?php

declare(strict_types=1);

namespace Tilttek\CharacterSheet\Tests\Unit\Fixture;

use Override;
use Tilttek\CharacterSheet\Contract\SheetObserver;
use Tilttek\CharacterSheet\Event\SheetEvent;

/**
 * An observer that keeps the events it is told, in order.
 */
final class Observed implements SheetObserver
{
    /** @var list<SheetEvent> */
    public array $events = [];

    #[Override]
    public function notify(SheetEvent $event): void
    {
        $this->events[] = $event;
    }
}
