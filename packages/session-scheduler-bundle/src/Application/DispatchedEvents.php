<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application;

use Override;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Throwable;
use Tilttek\SessionScheduler\Contract\SessionObserver;
use Tilttek\SessionScheduler\Event\ScheduleEvent;

/**
 * Hands each event of the schedule to the dispatcher of the application, as it is: at once, or once the work under way is
 * kept whole, never for one that failed.
 *
 * One change may raise many events, a session postponed each. A listener that fails is logged, and the next events still
 * go: the sessions are kept already, and nothing would tell the other members later.
 */
final class DispatchedEvents implements SessionObserver
{
    /** @var list<ScheduleEvent> */
    private array $held = [];

    private bool $holds = false;

    public function __construct(
        private readonly EventDispatcherInterface $dispatcher,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    #[Override]
    public function notify(ScheduleEvent $event): void
    {
        if ($this->holds) {
            $this->held[] = $event;

            return;
        }

        $this->send($event);
    }

    /**
     * Keeps the events of the work until it is done.
     *
     * @template T
     *
     * @param callable(): T $work
     *
     * @return T
     */
    public function after(callable $work): mixed
    {
        if ($this->holds) {
            return $work();
        }

        $this->holds = true;

        try {
            $result = $work();
        } catch (Throwable $throwable) {
            $this->release();

            throw $throwable;
        }

        foreach ($this->release() as $event) {
            $this->send($event);
        }

        return $result;
    }

    /**
     * @return list<ScheduleEvent>
     */
    private function release(): array
    {
        $events = $this->held;
        $this->held = [];
        $this->holds = false;

        return $events;
    }

    private function send(ScheduleEvent $event): void
    {
        try {
            $this->dispatcher->dispatch($event);
        } catch (Throwable $throwable) {
            $this->logger?->error('A listener of the event {event} of the series {series} failed.', [
                'event' => $event::class,
                'series' => $event->series,
                'exception' => $throwable,
            ]);
        }
    }
}
