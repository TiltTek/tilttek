<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Tests\Unit\Infrastructure;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\TestCase;
use Tilttek\Journal\Event\EntryRemoved;
use Tilttek\JournalBundle\Infrastructure\Event\DispatchingObserver;
use Tilttek\JournalBundle\Tests\Unit\Fixture\Recorder;

#[CoversClass(DispatchingObserver::class)]
final class DispatchingObserverTest extends TestCase
{
    public function testEachEventGoesToTheDispatcherAsItIs(): void
    {
        $dispatcher = new Recorder();
        $event = new EntryRemoved('e1', 'c1');

        new DispatchingObserver($dispatcher)->notify($event);

        self::assertSame([$event], $dispatcher->events);
    }

    #[DoesNotPerformAssertions]
    public function testWithoutADispatcherTheEventsGoNowhere(): void
    {
        new DispatchingObserver()->notify(new EntryRemoved('e1', 'c1'));
    }
}
