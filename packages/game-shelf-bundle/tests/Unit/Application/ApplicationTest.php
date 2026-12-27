<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Unit\Application;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use RuntimeException;
use Stringable;
use Symfony\Component\Clock\MockClock;
use Tilttek\GameCatalog\Catalog;
use Tilttek\GameCatalog\Contract\CatalogStore;
use Tilttek\GameNight\Choice\OwnedGame;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\Event\CopyAdded;
use Tilttek\GameShelf\Exception\InvalidShelf;
use Tilttek\GameShelf\Exception\ShelfConflict;
use Tilttek\GameShelf\Exception\ShelfException;
use Tilttek\GameShelf\Exception\ShelfRefused;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelf\Visibility;
use Tilttek\GameShelf\Wish;
use Tilttek\GameShelf\WishKind;
use Tilttek\GameShelf\WishLevel;
use Tilttek\GameShelfBundle\Application\Attempts;
use Tilttek\GameShelfBundle\Application\CatalogGames;
use Tilttek\GameShelfBundle\Application\DispatchedEvents;
use Tilttek\GameShelfBundle\Application\NewId;
use Tilttek\GameShelfBundle\Application\NightGames;
use Tilttek\GameShelfBundle\Application\NoMemberDirectory;
use Tilttek\GameShelfBundle\Application\NoShelfAccess;
use Tilttek\GameShelfBundle\Application\OpenGames;
use Tilttek\GameShelfBundle\Application\Sharing;
use Tilttek\GameShelfBundle\Application\WishOrder;
use Tilttek\GameShelfBundle\Infrastructure\Night\MemberShelves;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Database;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Listener;
use Tilttek\GameShelfBundle\Tests\Unit\Fixture\Site;

#[CoversClass(Attempts::class)]
#[CoversClass(CatalogGames::class)]
#[CoversClass(DispatchedEvents::class)]
#[CoversClass(MemberShelves::class)]
#[CoversClass(NewId::class)]
#[CoversClass(NightGames::class)]
#[CoversClass(NoMemberDirectory::class)]
#[CoversClass(NoShelfAccess::class)]
#[CoversClass(OpenGames::class)]
#[CoversClass(Sharing::class)]
#[CoversClass(WishOrder::class)]
final class ApplicationTest extends TestCase
{
    private Site $site;

    #[Override]
    protected function setUp(): void
    {
        $this->site = new Site(Database::sqlite());
    }

    /**
     * How the change ends, and how many times it was made.
     *
     * @return array{string, int}
     */
    private function attempts(int $conflicts, ShelfException $refusal): array
    {
        $tries = 0;

        try {
            $end = Attempts::run(static function () use (&$tries, $conflicts, $refusal): string {
                return ++$tries <= $conflicts ? throw $refusal : 'done';
            });
        } catch (ShelfException $shelfException) {
            $end = $shelfException::class;
        }

        return [$end, $tries];
    }

    public function testAChangeIsMadeAgainFourTimes(): void
    {
        $conflict = ShelfConflict::changed('ada');

        self::assertSame(['done', 1], $this->attempts(0, $conflict));
        self::assertSame(['done', 5], $this->attempts(4, $conflict));
        self::assertSame([ShelfConflict::class, 5], $this->attempts(5, $conflict));
        self::assertSame([ShelfRefused::class, 1], $this->attempts(1, ShelfRefused::because('No.')));
    }

    public function testTheCatalogueGivesTheGamesByIdentifier(): void
    {
        $games = new CatalogGames($this->site->catalog, $this->site->open);

        self::assertSame(['azul' => 'Azul', 'old' => 'Old game'], $games->titles(['azul', 'lost', 'old', 'azul']));
        self::assertSame(['azul' => 'Azul'], $games->search('azul', 5));
        self::assertSame([[], [], []], [$games->search('old', 5), $games->search('Azul le jeu', 5), $games->search('lost', 5)]);
        self::assertSame(['chess', 'azul'], $this->site->open->among(['chess', 'old', 'azul', 'lost']));

        foreach (['', "azul\n", '1azul', 'azul ', str_repeat('a', 129)] as $game) {
            self::assertNull($this->site->open->find($game), $game);
        }

        $this->site->catalog->add(str_repeat('a', 128), $this->site->catalog->get('azul')->details());
        self::assertNotNull($this->site->open->find(str_repeat('a', 128)));
    }

    public function testAWordThatNamesNoGameNeverReachesTheCatalogue(): void
    {
        $store = $this->createMock(CatalogStore::class);
        $store->expects(self::never())->method('entry');

        self::assertNull(new OpenGames(new Catalog($store, new MockClock()))->find('two words'));
    }

    public function testNobodyIsNamedNorLetInByDefault(): void
    {
        self::assertSame([], new NoMemberDirectory()->names('ada', ['bob']));
        self::assertNull(new NoShelfAccess()->member());
        self::assertFalse(new NoShelfAccess()->opens('ada', 'bob'));
    }

    public function testAnIdentifierIsThatOfTheKeyOfTheForm(): void
    {
        $key = NewId::key();

        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/D', $key);
        self::assertSame('copy-'.$key, NewId::copy($key));

        foreach ([null, '', 'azul', $key."\n", 'x'.$key, strtoupper(str_repeat('ab', 16))] as $other) {
            $drawn = NewId::copy($other);
            self::assertMatchesRegularExpression('/^copy-[0-9a-f]{32}$/D', $drawn);
            self::assertNotSame($drawn, NewId::copy($other));
        }
    }

    public function testAListenerThatFailsIsLoggedAndStopsNothing(): void
    {
        $logger = new class extends AbstractLogger {
            /** @var list<array{mixed, string, array<mixed>}> */
            public array $lines = [];

            #[Override]
            public function log(mixed $level, string|Stringable $message, array $context = []): void
            {
                $this->lines[] = [$level, (string) $message, $context];
            }
        };
        $failure = new RuntimeException('Down.');
        $listener = new Listener();
        $listener->does = static fn (): never => throw $failure;

        $event = new CopyAdded('ada', 'box', 'azul');

        new DispatchedEvents($listener)->notify($event);
        new DispatchedEvents($listener, $logger)->notify($event);

        self::assertSame([$event, $event], $listener->events);
        self::assertSame([['error', 'A listener of the event {event} of the game shelf of {member} failed.', ['event' => CopyAdded::class, 'member' => 'ada', 'exception' => $failure]]], $logger->lines);
    }

    public function testTheGamesOfTheNightsHaveBounds(): void
    {
        $this->site->rows->save(new Shelf('ada', [new Copy('box', 'azul'), new Copy('box-2', 'chess')]));
        $this->site->rows->showAtNights('ada', true);

        $games = new NightGames($this->site->rows);
        $crowd = array_map(static fn (int $number): string => 'member-'.$number, range(1, 1999));

        self::assertEquals([new OwnedGame('azul', 'ada'), new OwnedGame('chess', 'ada')], iterator_to_array(new MemberShelves($games)->games(['ada', 'ada'], 10), false));
        self::assertCount(1, iterator_to_array($games->of(['ada'], 1), false));
        self::assertCount(2, iterator_to_array($games->of([...$crowd, 'ada'], 10_000), false));
        self::assertSame([], $games->of([], 1));
    }

    /**
     * @return iterable<string, array{int, int, string}>
     */
    public static function bounds(): iterable
    {
        yield 'too many members' => [2001, 10, 'The games of at most 2000 members are read at once.'];
        yield 'no game' => [1, 0, 'At most 1 to 10000 games are given at once.'];
        yield 'too many games' => [1, 10_001, 'At most 1 to 10000 games are given at once.'];
    }

    #[DataProvider('bounds')]
    public function testTheGamesOfTheNightsAreRefusedOutOfTheirBounds(int $members, int $limit, string $reason): void
    {
        $this->expectException(InvalidShelf::class);
        $this->expectExceptionMessageIsOrContains($reason);

        new NightGames($this->site->rows)->of(array_map(static fn (int $number): string => 'member-'.$number, range(1, $members)), $limit);
    }

    public function testTheChoiceOfTheNightsIsApartFromTheVisibility(): void
    {
        $sharing = new Sharing($this->site->shelves, $this->site->store);
        $sharing->share('ada', Visibility::Private, Visibility::Members, true);

        $shelf = $this->site->rows->shelf('ada');
        self::assertSame([Visibility::Private, Visibility::Members, true], [$shelf->shelfVisibility, $shelf->wishlistVisibility, $this->site->rows->showsAtNights('ada')]);

        $this->site->store->before = [function (): void {
            $this->site->rows->save($this->site->rows->shelf('ada')->withCopy(new Copy('box', 'azul')));
        }];
        $sharing->share('ada', Visibility::Public, Visibility::Public, false);
        $shelf = $this->site->rows->shelf('ada');
        self::assertSame([Visibility::Public, 1, false], [$shelf->shelfVisibility, \count($shelf->copies()), $this->site->rows->showsAtNights('ada')]);
    }

    public function testAFailureNeverLeavesGamesShownThatTheMemberTookBack(): void
    {
        $sharing = new Sharing($this->site->shelves, $this->site->store);
        $sharing->share('ada', Visibility::Members, Visibility::Private, true);

        // The no is kept already when the shelf fails.
        $this->site->store->before = [static fn (): never => throw new RuntimeException('Down.')];
        self::assertSame([Visibility::Members, false], $this->afterAFailure($sharing, false));

        // The yes is not kept yet.
        $this->site->store->before = [static fn (): never => throw new RuntimeException('Down.')];
        self::assertSame([Visibility::Members, false], $this->afterAFailure($sharing, true));

        // Nor when it fails itself: the shelf alone is.
        $this->site->store->choosing = static fn (): never => throw new RuntimeException('Down.');
        self::assertSame([Visibility::Private, false], $this->afterAFailure($sharing, true));
    }

    /**
     * @return array{Visibility, bool}
     */
    private function afterAFailure(Sharing $sharing, bool $nights): array
    {
        try {
            $sharing->share('ada', Visibility::Private, Visibility::Private, $nights);
            self::fail('The database is down.');
        } catch (RuntimeException) {
            return [$this->site->rows->shelf('ada')->shelfVisibility, $this->site->rows->showsAtNights('ada')];
        }
    }

    public function testAWishMovesByOnePlaceWithinItsLevel(): void
    {
        $this->site->rows->save(new Shelf('ada', wishes: [
            new Wish('azul', level: WishLevel::MustHave),
            new Wish('chess'),
            new Wish('go', level: WishLevel::MustHave),
            new Wish('late', [WishKind::WantToPlay]),
            new Wish('old', level: WishLevel::MustHave),
            new Wish('alone', level: WishLevel::DontBuy),
        ]));
        $order = new WishOrder($this->site->shelves);

        foreach ([['up', 'azul'], ['down', 'old'], ['up', 'alone'], ['down', 'alone'], ['down', 'late']] as [$way, $game]) {
            'up' === $way ? $order->up('ada', $game) : $order->down('ada', $game);
        }

        self::assertSame(1, $this->site->rows->shelf('ada')->version);

        $order->up('ada', 'old');
        self::assertSame(['azul', 'old', 'go', 'alone', 'chess', 'late'], $this->wishlist());
        $order->down('ada', 'azul');
        self::assertSame(['old', 'azul', 'go', 'alone', 'chess', 'late'], $this->wishlist());
        $order->down('ada', 'chess');
        self::assertSame(['old', 'azul', 'go', 'alone', 'late', 'chess'], $this->wishlist());

        $this->expectExceptionObject(ShelfRefused::because('The game is not wished.'));
        $order->up('ada', 'missing');
    }

    /**
     * @return list<string>
     */
    private function wishlist(): array
    {
        return array_map(static fn (Wish $wish): string => $wish->game, $this->site->rows->shelf('ada')->wishlist());
    }
}
