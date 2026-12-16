<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoom\Tests\Unit\Booking;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\EscapeRoom\Booking\Session;
use Tilttek\EscapeRoom\Exception\InvalidRoom;
use Tilttek\EscapeRoom\Room;
use Tilttek\EscapeRoom\Tests\Unit\Fixture\Crypt;

#[CoversClass(Session::class)]
#[CoversClass(InvalidRoom::class)]
final class SessionTest extends TestCase
{
    /**
     * The crypt needs a quarter of an hour to be set again; the first session runs from 19:00 to 20:00 UTC.
     *
     * @return iterable<string, array{string, string, string, bool}>
     */
    public static function nextSessions(): iterable
    {
        yield 'right after the end' => ['s-2', '20:00', '21:00', true];
        yield 'one second before the room is set' => ['s-2', '20:14:59', '21:00', true];
        yield 'once the room is set' => ['s-2', '20:15', '21:15', false];
        yield 'before, ending as the first starts' => ['s-2', '17:45', '18:45', false];
        yield 'before, its reset running into the first' => ['s-2', '17:50', '18:50', true];
        yield 'inside the first' => ['s-2', '19:10', '19:20', true];
        yield 'the same session' => ['s-1', '19:00', '20:00', false];
    }

    #[DataProvider('nextSessions')]
    public function testASessionClashesUntilTheRoomIsSetAgain(string $id, string $starts, string $ends, bool $clashes): void
    {
        $room = Crypt::withChoices();
        $first = $this->session('s-1', '19:00', '20:00');
        $other = $this->session($id, $starts, $ends);

        self::assertSame($clashes, $first->clashesWith($other, $room));
        self::assertSame($clashes, $other->clashesWith($first, $room));
    }

    public function testWithoutResetTheNextSessionStartsAtTheEnd(): void
    {
        self::assertFalse($this->session('s-1', '19:00', '20:00')->clashesWith($this->session('s-2', '20:00', '21:00'), Crypt::room()));
        self::assertTrue($this->session('s-1', '19:00', '20:00')->clashesWith($this->session('s-2', '19:59:59', '21:00'), Crypt::room()));
    }

    public function testSessionsOfOtherRoomsNeverClash(): void
    {
        $other = new Session('s-2', 'cell', new DateTimeImmutable('2026-11-14 19:00 UTC'), new DateTimeImmutable('2026-11-14 20:00 UTC'));

        self::assertFalse($this->session('s-1', '19:00', '20:00')->clashesWith($other, Crypt::withChoices()));
    }

    public function testTheRoomIsTheSessionOne(): void
    {
        $this->expectException(InvalidRoom::class);
        $this->expectExceptionMessageIsOrContains('The session "s-1" is one of the room "crypt", not "cell".');

        $this->session('s-1', '19:00', '20:00')->clashesWith($this->session('s-2', '21:00', '22:00'), new Room('cell', 'The cell', Crypt::room()->scenario));
    }

    private function session(string $id, string $starts, string $ends): Session
    {
        return new Session($id, 'crypt', new DateTimeImmutable('2026-11-14 '.$starts.' UTC'), new DateTimeImmutable('2026-11-14 '.$ends.' UTC'));
    }
}
