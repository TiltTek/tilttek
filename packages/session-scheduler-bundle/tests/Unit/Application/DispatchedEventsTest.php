<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Application;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\SessionScheduler\Event\SeriesChanged;
use Tilttek\SessionScheduler\Event\SeriesCreated;
use Tilttek\SessionScheduler\Event\SessionHeld;
use Tilttek\SessionSchedulerBundle\Application\DispatchedEvents;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Listener;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Log;

#[CoversClass(DispatchedEvents::class)]
final class DispatchedEventsTest extends TestCase
{
    public function testAListenerThatFailsIsLoggedAndTheNextEventsGo(): void
    {
        $listener = new Listener();
        $log = new Log();
        $failure = new RuntimeException('Down.');
        $listener->does = static function (object $event) use ($failure): void {
            if ($event instanceof SeriesCreated) {
                throw $failure;
            }
        };
        $events = new DispatchedEvents($listener, $log);
        $result = $events->after(static function () use ($events): string {
            $events->notify(new SeriesCreated('s1'));
            $events->notify(new SessionHeld('s1', 'a'));

            return 'done';
        });

        self::assertSame(['done', ['SeriesCreated', 'SessionHeld']], [$result, $listener->told()]);
        self::assertSame([['A listener of the event {event} of the series {series} failed.', ['event' => SeriesCreated::class, 'series' => 's1', 'exception' => $failure]]], $log->lines);
    }

    public function testWithoutALogAFailureStillStopsNothing(): void
    {
        $listener = new Listener();
        $listener->does = static fn (): never => throw new RuntimeException('Down.');

        $events = new DispatchedEvents($listener);
        $events->notify(new SeriesCreated('s1'));
        $events->notify(new SeriesCreated('s2'));

        self::assertCount(2, $listener->events);
    }

    public function testAListenerMayChangeTheScheduleInItsTurn(): void
    {
        $listener = new Listener();
        $events = new DispatchedEvents($listener);
        $listener->does = static function (object $event) use ($events, $listener): void {
            if ($event instanceof SeriesCreated) {
                $events->after(static function () use ($events, $listener): void {
                    $events->notify(new SeriesChanged('s1'));
                    self::assertCount(1, $listener->events);
                });
            }
        };
        $events->after(static function () use ($events): void {
            $events->notify(new SeriesCreated('s1'));
            $events->notify(new SessionHeld('s1', 'a'));
        });

        self::assertSame(['SeriesCreated', 'SeriesChanged', 'SessionHeld'], $listener->told());
    }
}
