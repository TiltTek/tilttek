<?php

declare(strict_types=1);

namespace Tilttek\Journal\Tests\Unit\Fixture;

use Override;
use Tilttek\Journal\Contract\SessionEventSourceInterface;
use Tilttek\Journal\SessionEvent;

/**
 * The events of sessions, by journal and session.
 */
final class Events implements SessionEventSourceInterface
{
    /** @var array<string, list<SessionEvent>> */
    public array $events = [];

    /**
     * @param list<SessionEvent> $events
     */
    public function add(string $journal, string $session, array $events): void
    {
        $this->events[$journal.'/'.$session] = $events;
    }

    #[Override]
    public function events(string $journal, string $session): array
    {
        return $this->events[$journal.'/'.$session] ?? [];
    }
}
