<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroup\Tests\Unit;

use Phil\Listings\CriterionType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LookingForGroup\Exception\InvalidPost;
use Tilttek\LookingForGroup\Exception\UnknownSystem;
use Tilttek\LookingForGroup\PostKind;
use Tilttek\LookingForGroup\Seats;
use Tilttek\LookingForGroup\WeeklySlot;

#[CoversClass(PostKind::class)]
#[CoversClass(Seats::class)]
#[CoversClass(WeeklySlot::class)]
#[CoversClass(InvalidPost::class)]
#[CoversClass(UnknownSystem::class)]
final class ValuesTest extends TestCase
{
    public function testEachKindAnswersTheOther(): void
    {
        self::assertSame(PostKind::Players, PostKind::Table->counterpart());
        self::assertSame(PostKind::Table, PostKind::Players->counterpart());
        self::assertSame('table', PostKind::Table->value);
        self::assertSame('players', PostKind::Players->value);
    }

    public function testSeatsRunFromOneToTwenty(): void
    {
        self::assertSame(1, Seats::of(1)->count);
        self::assertSame(20, Seats::of(Seats::MAX)->count);
        self::assertSame(20, Seats::MAX);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function seatsOutOfBounds(): iterable
    {
        yield 'none' => [0];
        yield 'too many' => [21];
    }

    #[DataProvider('seatsOutOfBounds')]
    public function testSeatsOutOfBoundsAreRefused(int $count): void
    {
        $this->expectException(InvalidPost::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('A table or a group has 1 to 20 seats; %d is out of bounds.', $count));

        Seats::of($count);
    }

    public function testATableListsTheRangeOfItsOpenSeatsAndAGroupItsSize(): void
    {
        $table = Seats::of(4)->listedAs(PostKind::Table);
        $group = Seats::of(3)->listedAs(PostKind::Players);

        self::assertSame('lfg.seats', $table->name);
        self::assertSame(CriterionType::Range, $table->type);
        self::assertSame([1, 4], [$table->min, $table->max]);
        self::assertSame([3, 3], [$group->min, $group->max]);
    }

    /**
     * @return iterable<string, array{int, int, bool}>
     */
    public static function groupsAndTables(): iterable
    {
        yield 'a smaller group fits' => [2, 4, true];
        yield 'a group of the open seats fits' => [4, 4, true];
        yield 'a larger group does not fit' => [5, 4, false];
    }

    #[DataProvider('groupsAndTables')]
    public function testAGroupFitsATableWithEnoughOpenSeats(int $group, int $open, bool $fits): void
    {
        self::assertSame($fits, Seats::of($open)->listedAs(PostKind::Table)->meets(Seats::of($group)->wantedIn(PostKind::Table)));
        self::assertSame($fits, Seats::of($group)->listedAs(PostKind::Players)->meets(Seats::of($open)->wantedIn(PostKind::Players)));
    }

    public function testASlotKeepsItsDayAndMinutes(): void
    {
        $slot = WeeklySlot::on(4, '19:00', '23:30');

        self::assertSame(4, $slot->day);
        self::assertSame(1140, $slot->startMinute);
        self::assertSame(1410, $slot->endMinute);
        self::assertSame(270, $slot->length());
        self::assertSame(3 * 1440 + 1140, $slot->weekStart());
    }

    public function testASlotRunsFromMondayMidnightToSundayMidnight(): void
    {
        self::assertSame(0, WeeklySlot::on(1, '00:00', '00:01')->weekStart());
        self::assertSame(1440, WeeklySlot::on(7, '23:59', '24:00')->endMinute);
        self::assertSame(6 * 1440 + 1439, WeeklySlot::on(7, '23:59', '24:00')->weekStart());
        self::assertSame(1439, WeeklySlot::on(1, '00:00', '23:59')->endMinute);
        self::assertSame(1, WeeklySlot::on(1, '09:00', '09:01')->length());
        self::assertSame(1440, WeeklySlot::MINUTES_PER_DAY);
    }

    /**
     * @return iterable<string, array{int, string, string, string}>
     */
    public static function invalidSlots(): iterable
    {
        yield 'day zero' => [0, '10:00', '11:00', 'A day of the week runs from 1, Monday, to 7, Sunday; 0 is not one.'];
        yield 'day eight' => [8, '10:00', '11:00', 'A day of the week runs from 1, Monday, to 7, Sunday; 8 is not one.'];
        yield 'empty' => [1, '10:00', '10:00', 'A slot ends after it starts; 10:00 is not after 10:00.'];
        yield 'backwards' => [1, '11:00', '10:59', 'A slot ends after it starts; 10:59 is not after 11:00.'];
        yield 'start at midnight of the end' => [1, '24:00', '24:00', 'A time is written HH:MM, from 00:00 to 23:59; "24:00" is not one.'];
        yield 'hour 24' => [1, '10:00', '24:01', 'A time is written HH:MM, from 00:00 to 23:59; "24:01" is not one.'];
        yield 'minute 60' => [1, '10:60', '11:00', 'A time is written HH:MM, from 00:00 to 23:59; "10:60" is not one.'];
        yield 'one digit' => [1, '9:00', '11:00', 'A time is written HH:MM, from 00:00 to 23:59; "9:00" is not one.'];
        yield 'trailing' => [1, '09:00x', '11:00', 'A time is written HH:MM, from 00:00 to 23:59; "09:00x" is not one.'];
        yield 'leading' => [1, 'x09:00', '11:00', 'A time is written HH:MM, from 00:00 to 23:59; "x09:00" is not one.'];
        yield 'newline' => [1, "09:00\n", '11:00', "A time is written HH:MM, from 00:00 to 23:59; \"09:00\n\" is not one."];
    }

    #[DataProvider('invalidSlots')]
    public function testAnInvalidSlotIsRefused(int $day, string $start, string $end, string $message): void
    {
        $this->expectException(InvalidPost::class);
        $this->expectExceptionMessageIsOrContains($message);

        WeeklySlot::on($day, $start, $end);
    }

    public function testHoursRunToTwentyThree(): void
    {
        self::assertSame(23 * 60 + 59, WeeklySlot::on(1, '23:59', '24:00')->startMinute);
        self::assertSame(20 * 60, WeeklySlot::on(1, '20:00', '21:00')->startMinute);
        self::assertSame(19 * 60 + 5, WeeklySlot::on(1, '19:05', '21:00')->startMinute);
    }

    public function testAnUnknownSystemIsNamed(): void
    {
        self::assertSame('The game system "fate" is not one the application knows.', UnknownSystem::of('fate')->getMessage());
    }
}
