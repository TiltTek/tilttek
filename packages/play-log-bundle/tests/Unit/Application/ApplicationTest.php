<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Application;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use RuntimeException;
use Stringable;
use Tilttek\PlayLog\Event\PlayDeleted;
use Tilttek\PlayLog\Event\PlayRecorded;
use Tilttek\PlayLogBundle\Application\CatalogGames;
use Tilttek\PlayLogBundle\Application\DispatchedEvents;
use Tilttek\PlayLogBundle\Application\NewId;
use Tilttek\PlayLogBundle\Application\NoPlayerAccess;
use Tilttek\PlayLogBundle\Application\NoPlayerDirectory;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Database;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Listener;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Site;

#[CoversClass(CatalogGames::class)]
#[CoversClass(DispatchedEvents::class)]
#[CoversClass(NewId::class)]
#[CoversClass(NoPlayerAccess::class)]
#[CoversClass(NoPlayerDirectory::class)]
final class ApplicationTest extends TestCase
{
    public function testAKeyGivesTheSamePlayAndAnythingElseANewOne(): void
    {
        $key = NewId::key();

        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/D', $key);
        self::assertSame('play-'.$key, NewId::play($key));
        self::assertNotSame(NewId::key(), $key);

        foreach ([null, '', substr($key, 1), $key.'0', str_repeat('A', 32), $key."\n", ' '.$key, str_repeat('g', 32)] as $other) {
            $id = NewId::play($other);
            self::assertMatchesRegularExpression('/^play-[0-9a-f]{32}$/D', $id);
            self::assertNotSame([$other, $id], [$other, NewId::play($other)]);
        }
    }

    public function testTheCatalogueGivesItsTitlesAndTheGameOfAnIdentifier(): void
    {
        $site = new Site(Database::sqlite());
        $games = new CatalogGames($site->catalog);
        $site->catalog->hide('chess');

        self::assertSame(['azul' => 'Azul', 'chess' => 'Chess'], $games->titles(['azul', 'gone', 'chess', 'azul']));
        self::assertSame([['azul' => 'Azul'], [], [], []], [$games->search('azul', 5), $games->search('chess', 5), $games->search('gone', 5), $games->search('What? <b>', 5)]);
    }

    public function testNobodyIsNamedNorAdmittedWithoutTheApplication(): void
    {
        self::assertSame([null, [], [], []], [new NoPlayerAccess()->member(), new NoPlayerAccess()->groups('ada'), new NoPlayerDirectory()->names(['ada'], 'ada'), new NoPlayerDirectory()->companions('ada')]);
    }

    public function testTheEventsGoThroughTheDispatcher(): void
    {
        $site = new Site(Database::sqlite());
        $site->play();
        $site->log->confirm('one', 'bob');

        self::assertSame(['PlayRecorded', 'SeatLinked', 'SeatPending', 'SeatLinked'], $site->listener->told());
    }

    public function testAListenerThatFailsIsLoggedAndTheNextEventsStillGo(): void
    {
        $logger = new class extends AbstractLogger {
            /** @var list<array{mixed, string, array<mixed>}> */
            public array $lines = [];

            public function log(mixed $level, string|Stringable $message, array $context = []): void
            {
                $this->lines[] = [$level, (string) $message, $context];
            }
        };
        $listener = new Listener();
        $failure = new RuntimeException('Down.');
        $listener->does = static fn (object $event): mixed => $event instanceof PlayRecorded ? throw $failure : null;
        $events = new DispatchedEvents($listener, $logger);

        $events->notify(new PlayRecorded('one', 'azul', 'ada'));
        $events->notify($deleted = new PlayDeleted('one', 'azul', 'ada'));

        self::assertSame([['error', 'A listener of the event {event} of the play {play} failed.', ['event' => PlayRecorded::class, 'play' => 'one', 'exception' => $failure]]], $logger->lines);
        self::assertSame($deleted, $listener->events[1] ?? null);

        // Without a logger, the page answers all the same.
        new DispatchedEvents($listener)->notify(new PlayRecorded('one', 'azul', 'ada'));
        self::assertCount(3, $listener->events);
    }
}
