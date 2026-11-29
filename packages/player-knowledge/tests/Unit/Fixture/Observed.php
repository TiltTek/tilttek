<?php

declare(strict_types=1);

namespace Tilttek\PlayerKnowledge\Tests\Unit\Fixture;

use Override;
use Tilttek\PlayerKnowledge\Contract\KnowledgeObserverInterface;
use Tilttek\PlayerKnowledge\Event\KnowledgeEventInterface;

/**
 * An observer that keeps the events it is told, in order.
 */
final class Observed implements KnowledgeObserverInterface
{
    /** @var list<KnowledgeEventInterface> */
    public array $events = [];

    #[Override]
    public function notify(KnowledgeEventInterface $event): void
    {
        $this->events[] = $event;
    }

    public function clear(): void
    {
        $this->events = [];
    }
}
