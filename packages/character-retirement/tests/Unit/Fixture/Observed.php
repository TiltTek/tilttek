<?php

declare(strict_types=1);

namespace Tilttek\CharacterRetirement\Tests\Unit\Fixture;

use Override;
use Tilttek\CharacterRetirement\Contract\EndingObserverInterface;
use Tilttek\CharacterRetirement\Event\EndingEventInterface;

/**
 * An observer that keeps the events it is told, in order.
 */
final class Observed implements EndingObserverInterface
{
    /** @var list<EndingEventInterface> */
    public array $events = [];

    #[Override]
    public function notify(EndingEventInterface $event): void
    {
        $this->events[] = $event;
    }

    public function clear(): void
    {
        $this->events = [];
    }
}
