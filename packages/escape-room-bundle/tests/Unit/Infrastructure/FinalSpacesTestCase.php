<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Tests\Unit\Infrastructure;

use Closure;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\EscapeRoom\Booking\SeatBooking;
use Tilttek\EscapeRoom\Booking\Session;
use Tilttek\EscapeRoom\Exception\InvalidRoom;
use Tilttek\EscapeRoom\RoomResult;
use Tilttek\EscapeRoomBundle\Application\Screen;
use Tilttek\EscapeRoomBundle\Application\ScreenKind;
use Tilttek\EscapeRoomBundle\Infrastructure\Doctrine\DbalGameStore;
use Tilttek\EscapeRoomBundle\Infrastructure\Doctrine\DbalResultStore;
use Tilttek\EscapeRoomBundle\Infrastructure\Doctrine\DbalScreenStore;
use Tilttek\EscapeRoomBundle\Infrastructure\Doctrine\DbalSeatLedger;
use Tilttek\EscapeRoomBundle\Infrastructure\Doctrine\EscapeRoomTables;

/**
 * Two identifiers that differ by final spaces only, on a database that ignores them: neither reads, replaces nor erases
 * what is the other's.
 */
abstract class FinalSpacesTestCase extends TestCase
{
    protected Connection $connection;

    /**
     * A connection to the tables of the bundle, empty.
     */
    abstract protected function connection(): Connection;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = $this->connection();
    }

    public function testTheGamesAndTheResultsOfATeamAreNeverThoseOfAnother(): void
    {
        $games = new DbalGameStore($this->connection);
        $results = new DbalResultStore($this->connection);
        $result = new RoomResult('crypt', self::member('ann'), null, 60, 60, 0, 0, 0, self::at(), true);
        $values = ['room' => 'crypt', 'team' => 'member:ann', 'session' => null, 'public' => true];
        self::assertTrue($games->create('g1', $values, null));
        $results->record('g1', 0, $result);

        self::assertSame([], $games->ofTeam(self::member('ann ')));
        self::assertSame(0, $games->eraseTeam(self::member('ann '), self::member('gone')));
        self::assertSame([], $results->ofTeam(self::member('ann ')));
        self::assertSame(0, $results->forgetTeam(self::member('ann ')));

        self::assertSame(['g1' => $values], $games->ofTeam(self::member('ann')));
        self::assertSame(1, $games->eraseTeam(self::member('ann'), self::member('gone')));
        self::assertEquals(['g1' => $result], $results->ofTeam(self::member('ann')));
        self::assertSame(1, $results->forgetTeam(self::member('ann')));
    }

    public function testTheScreensOfAHostAreNeverThoseOfAnother(): void
    {
        $store = new DbalScreenStore($this->connection);
        $screen = new Screen(ScreenKind::Message, self::member('ann'), self::at(), message: 'Look up.');
        $store->show('g1', $screen);

        self::assertSame([], $store->ofHost(self::member('ann ')));
        self::assertSame(0, $store->eraseHost(self::member('ann '), self::member('gone')));

        self::assertEquals(['g1' => $screen], $store->ofHost(self::member('ann')));
        self::assertSame(1, $store->eraseHost(self::member('ann'), self::member('gone')));
    }

    public function testTheBookingsOfAPartyAndOfASessionAreNeverThoseOfAnother(): void
    {
        $ledger = new DbalSeatLedger($this->connection, new MockClock('2026-11-12 20:00:00 UTC'));
        $booking = new SeatBooking('b1', 's1', self::member('ann'), 2, false);
        self::assertNull($ledger->hold(self::session('s1'), $booking, static fn (): null => null));

        self::assertSame([], $ledger->bookings(self::session('s1 ')));
        self::assertSame([], $ledger->ofParty(self::member('ann ')));
        self::assertSame(0, $ledger->eraseParty(self::member('ann '), self::member('gone')));
        $this->assertRefused(static fn (): mixed => $ledger->hold(self::session('s1 '), new SeatBooking('b1 ', 's1 ', self::member('bob'), 1, false), static fn (): null => null));

        $held = [];
        self::assertNull($ledger->hold(self::session('s1 '), new SeatBooking('b2', 's1 ', self::member('bob'), 1, false), static function (array $bookings) use (&$held): null {
            $held = $bookings;

            return null;
        }));
        self::assertSame([], $held);

        self::assertEquals([$booking], $ledger->bookings(self::session('s1')));
        self::assertEquals([$booking], $ledger->ofParty(self::member('ann')));
        self::assertSame(1, $ledger->eraseParty(self::member('ann'), self::member('gone')));
    }

    public function testWhatIsOfOneIsGivenInOrderWhateverTheOrderOfTheWrites(): void
    {
        $games = new DbalGameStore($this->connection);
        $results = new DbalResultStore($this->connection);
        $screens = new DbalScreenStore($this->connection);

        foreach (['g2', 'g1'] as $game) {
            $games->create($game, ['room' => 'crypt', 'team' => 'member:ann', 'session' => null, 'public' => true], null);
            $results->record($game, 0, new RoomResult('crypt', self::member('ann'), null, 60, 60, 0, 0, 0, self::at(), true));
            $screens->show($game, new Screen(ScreenKind::Message, self::member('ann'), self::at(), message: 'Look up.'));
        }

        self::assertSame(['g1', 'g2'], array_keys($games->ofTeam(self::member('ann'))));
        self::assertSame(['g1', 'g2'], array_keys($results->ofTeam(self::member('ann'))));
        self::assertSame(['g1', 'g2'], array_keys($screens->ofHost(self::member('ann'))));

        $ledger = new DbalSeatLedger($this->connection, new MockClock('2026-11-12 20:00:00 UTC'));

        foreach (['b1' => 's2', 'b2' => 's2', 'b3' => 's1'] as $id => $session) {
            $ledger->hold(self::session($session), new SeatBooking($id, $session, self::member('ann'), 1, false), static fn (): null => null);
        }

        // The first booking written now comes last in its session.
        $this->connection->update(EscapeRoomTables::BOOKINGS, ['position' => 9], ['id' => 'b1']);

        self::assertSame(['b3', 'b2', 'b1'], array_column($ledger->ofParty(self::member('ann')), 'id'));
        self::assertSame(['b2', 'b1'], array_column($ledger->bookings(self::session('s2')), 'id'));
    }

    private static function session(string $id): Session
    {
        return new Session($id, 'crypt', self::at(), self::at('2026-11-12 21:00:00'));
    }

    private static function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }

    private static function at(string $moment = '2026-11-12 20:00:00'): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }

    /**
     * @param Closure(): mixed $write
     */
    private function assertRefused(Closure $write): void
    {
        try {
            $write();
        } catch (InvalidRoom $invalidRoom) {
            self::assertStringContainsString('final spaces', $invalidRoom->getMessage());

            return;
        }

        self::fail('The second identifier is refused.');
    }
}
