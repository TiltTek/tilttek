<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Application;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\PlayLogBundle\Application\CatalogGames;
use Tilttek\PlayLogBundle\Application\DispatchedEvents;
use Tilttek\PlayLogBundle\Application\NewId;
use Tilttek\PlayLogBundle\Application\NoPlayerAccess;
use Tilttek\PlayLogBundle\Application\NoPlayerDirectory;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Database;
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
}
