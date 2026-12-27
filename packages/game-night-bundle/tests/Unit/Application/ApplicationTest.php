<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Application;

use Closure;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use RuntimeException;
use Stringable;
use Tilttek\GameCatalog\Catalog;
use Tilttek\GameCatalog\Contract\CatalogStore;
use Tilttek\GameNight\Event\NightCancelled;
use Tilttek\GameNight\Event\SeatOffered;
use Tilttek\GameNight\Table;
use Tilttek\GameNightBundle\Application\CatalogGames;
use Tilttek\GameNightBundle\Application\ConfiguredVenues;
use Tilttek\GameNightBundle\Application\DispatchedEvents;
use Tilttek\GameNightBundle\Application\NewId;
use Tilttek\GameNightBundle\Application\NoClubLibrary;
use Tilttek\GameNightBundle\Application\NoMemberDirectory;
use Tilttek\GameNightBundle\Application\NoNightAccess;
use Tilttek\GameNightBundle\Application\NoShelves;
use Tilttek\GameNightBundle\Application\OpenGames;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Database;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Listener;
use Tilttek\GameNightBundle\Tests\Unit\Fixture\Site;

#[CoversClass(CatalogGames::class)]
#[CoversClass(ConfiguredVenues::class)]
#[CoversClass(DispatchedEvents::class)]
#[CoversClass(NewId::class)]
#[CoversClass(NoClubLibrary::class)]
#[CoversClass(NoMemberDirectory::class)]
#[CoversClass(NoNightAccess::class)]
#[CoversClass(NoShelves::class)]
#[CoversClass(OpenGames::class)]
final class ApplicationTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(?string): string, string}>
     */
    public static function identifiers(): iterable
    {
        yield 'a night' => [NewId::night(...), 'night-'];
        yield 'a table' => [NewId::table(...), 'table-'];
        yield 'a play' => [NewId::play(...), 'play-'];
    }

    /**
     * @param Closure(?string): string $made
     */
    #[DataProvider('identifiers')]
    public function testAKeyGivesTheSameIdentifierAndAnythingElseANewOne(Closure $made, string $prefix): void
    {
        $key = NewId::key();
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/D', $key);
        self::assertNotSame(NewId::key(), $key);
        self::assertSame([$prefix.$key, $prefix.$key], [$made($key), $made($key)]);

        foreach ([null, '', substr($key, 1), $key.'0', str_repeat('A', 32), $key."\n", ' '.$key, str_repeat('g', 32)] as $other) {
            $id = $made($other);
            self::assertMatchesRegularExpression('/^'.$prefix.'[0-9a-f]{32}$/D', $id);
            self::assertNotSame($id, $made($other));
        }
    }

    public function testOnlyTheGamesOfTheCatalogueThatAreNotHiddenAreOpen(): void
    {
        $site = new Site(Database::sqlite());
        $site->catalog->add('a'.str_repeat('b', 127), $site->catalog->get('azul')->details());
        $site->catalog->add('Azul.2:3@bgg_-', $site->catalog->get('azul')->details());
        $site->catalog->hide('chess');

        $found = array_map(static fn (string $game): ?string => $site->open->find($game)?->id, ['azul', 'chess', 'gone', 'a'.str_repeat('b', 127), 'Azul.2:3@bgg_-']);

        self::assertSame(['azul', null, null, 'a'.str_repeat('b', 127), 'Azul.2:3@bgg_-'], $found);
        self::assertSame(['azul'], $site->open->among(['gone', 'chess', 'azul']));
    }

    /**
     * PostgreSQL refuses a text with a null character or of another encoding: it never gets there.
     */
    public function testATextThatIsNoIdentifierNeverReachesTheCatalogue(): void
    {
        $store = $this->createMock(CatalogStore::class);
        $store->expects(self::never())->method('entry');
        $catalog = new Catalog($store, new Site(Database::sqlite())->clock);
        $open = new OpenGames($catalog);
        $games = new CatalogGames($catalog, $open);

        foreach (['', "azul\0", "az\xFFul", "azul\n", ' azul', '1azul', 'What? <b>', 'a'.str_repeat('b', 128)] as $text) {
            self::assertNull($open->find($text));
            self::assertSame([], $games->search($text, 5));
        }
    }

    public function testTheCatalogueGivesItsTitlesAndTheGameOfAnIdentifier(): void
    {
        $site = new Site(Database::sqlite());
        $games = new CatalogGames($site->catalog, $site->open);
        $site->catalog->hide('chess');

        self::assertSame(['azul' => 'Azul', 'chess' => 'Chess'], $games->titles(['azul', 'gone', 'chess', 'azul']));
        self::assertSame([['azul' => 'Azul'], [], []], [$games->search('azul', 5), $games->search('chess', 5), $games->search('gone', 5)]);
    }

    public function testNobodyIsNamedNorAdmittedWithoutTheApplication(): void
    {
        $access = new NoNightAccess();
        self::assertSame([null, false, false], [$access->member(), $access->plans('ada'), $access->manages('ada')]);
        self::assertSame([[], []], [new NoMemberDirectory()->names(['ada'], 'ada'), new NoMemberDirectory()->hosts()]);
        self::assertSame([[], []], [[...new NoClubLibrary()->games()], [...new NoShelves()->games(['ada'], 5)]]);
    }

    public function testTheVenuesAreThoseOfTheConfiguration(): void
    {
        $venues = new ConfiguredVenues(['club' => 'The club', 'cafe' => 'The café']);

        self::assertSame([['cafe' => 'The café'], ['club' => 'The club', 'cafe' => 'The café']], [$venues->names(['cafe', 'gone']), $venues->open()]);
        self::assertSame([], new ConfiguredVenues()->open());
    }

    public function testAListenerThatFailsIsLoggedAndTheNextEventsGo(): void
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
        $listener->does = static fn (object $event): mixed => $event instanceof NightCancelled ? throw $failure : null;
        $events = new DispatchedEvents($listener, $logger);

        $events->notify(new NightCancelled('one'));
        $events->notify($offered = new SeatOffered('one', 'ada'));

        self::assertSame([['error', 'A listener of the event {event} of the game night {night} failed.', ['event' => NightCancelled::class, 'night' => 'one', 'exception' => $failure]]], $logger->lines);
        self::assertSame($offered, $listener->events[1] ?? null);

        // Without a logger, the page answers all the same.
        new DispatchedEvents($listener)->notify(new NightCancelled('one'));
        self::assertCount(3, $listener->events);
    }

    public function testEachMemberServedIsToldEvenWhenAListenerFails(): void
    {
        $site = new Site(Database::sqlite());
        $site->night(members: ['ada', 'bob', 'cleo', 'dan']);
        $site->listener->does = static fn (): never => throw new LogicException('Down.');
        $site->nights->addTable('one', new Table('second', 2));

        self::assertSame(['SeatOffered', 'SeatOffered'], $site->listener->told());
        self::assertSame(['+ada', '+bob', '+cleo', '+dan'], $site->members());
    }
}
