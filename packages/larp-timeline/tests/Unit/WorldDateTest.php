<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\FantasyCalendar\Exception\FantasyCalendarException;
use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;
use Tilttek\LarpTimeline\Precision;
use Tilttek\LarpTimeline\Span;
use Tilttek\LarpTimeline\Tests\Unit\Fixture\World;
use Tilttek\LarpTimeline\Text;
use Tilttek\LarpTimeline\WorldDate;

#[CoversClass(WorldDate::class)]
#[CoversClass(Span::class)]
#[CoversClass(Precision::class)]
#[CoversClass(Text::class)]
#[CoversClass(InvalidLarpTimeline::class)]
final class WorldDateTest extends TestCase
{
    /**
     * @return iterable<string, array{string, Precision, int, int, int, bool, bool}>
     */
    public static function texts(): iterable
    {
        yield 'a day' => ['1420-03-15', Precision::Day, 1420, 3, 15, false, false];
        yield 'a day of a long month' => ['7-100-1000', Precision::Day, 7, 100, 1000, false, false];
        yield 'a day before year 0' => ['-1420-03-05~', Precision::Day, -1420, 3, 5, true, false];
        yield 'a month' => ['1420-03?', Precision::Month, 1420, 3, 0, false, true];
        yield 'a year' => ['1420%', Precision::Year, 1420, 0, 0, true, true];
        yield 'year 0' => ['0', Precision::Year, 0, 0, 0, false, false];
        yield 'the farthest year' => ['-1000000', Precision::Year, -1_000_000, 0, 0, false, false];
        yield 'a decade' => ['142X', Precision::Decade, 1420, 0, 0, false, false];
        yield 'a decade before year 0' => ['-142X~', Precision::Decade, -1420, 0, 0, true, false];
        yield 'the decade of year 0' => ['0X', Precision::Decade, 0, 0, 0, false, false];
        yield 'the decade just before year 0' => ['-0X', Precision::Decade, -1, 0, 0, false, false];
        yield 'a century' => ['14XX?', Precision::Century, 1400, 0, 0, false, true];
        yield 'a century before year 0' => ['-14XX', Precision::Century, -1400, 0, 0, false, false];
        yield 'the century just before year 0' => ['-0XX', Precision::Century, -1, 0, 0, false, false];
        yield 'the last decade' => ['100000X', Precision::Decade, 1_000_000, 0, 0, false, false];
        yield 'the last century' => ['10000XX', Precision::Century, 1_000_000, 0, 0, false, false];
    }

    #[DataProvider('texts')]
    public function testATextReadsToItsDateAndBack(string $text, Precision $precision, int $year, int $month, int $day, bool $approximate, bool $uncertain): void
    {
        $date = WorldDate::fromString($text);

        self::assertSame($precision, $date->precision);
        self::assertSame($year, $date->year);
        self::assertSame($month, $date->month);
        self::assertSame($day, $date->day);
        self::assertSame($approximate, $date->approximate);
        self::assertSame($uncertain, $date->uncertain);
        self::assertSame($text, $date->toString());
    }

    public function testATextIsWrittenCanonically(): void
    {
        self::assertSame('1420-03-05', WorldDate::fromString('01420-003-005')->toString());
        self::assertSame('5-01-01', WorldDate::day(5, 1, 1)->toString());
        self::assertSame('1420-03', WorldDate::month(1420, 3)->toString());
        self::assertSame('-5', WorldDate::inYear(-5)->toString());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function refusedTexts(): iterable
    {
        yield 'empty' => [''];
        yield 'a month of one digit' => ['1420-3'];
        yield 'a day of one digit' => ['1420-03-5'];
        yield 'two marks' => ['1420~?'];
        yield 'a decade with a month' => ['142X-03'];
        yield 'three X' => ['1XXX'];
        yield 'a space' => [' 1420'];
        yield 'a trailing line' => ["1420\n"];
        yield 'month 0' => ['1420-00'];
        yield 'month 101' => ['1420-101'];
        yield 'day 0' => ['1420-01-00'];
        yield 'day 1001' => ['1420-01-1001'];
        yield 'a year too far' => ['1000001'];
        yield 'a year before the first' => ['-1000001'];
        yield 'a decade too far' => ['100001X'];
        yield 'a century too far' => ['10001XX'];
        yield 'a signed year 0' => ['-0'];
        yield 'a signed month of year 0' => ['-0-01'];
        yield 'eight digits' => ['10000000'];
        yield 'not UTF-8' => ["\xff"];
    }

    #[DataProvider('refusedTexts')]
    public function testATextThatIsNotADateIsRefused(string $text): void
    {
        $this->expectException(InvalidLarpTimeline::class);

        WorldDate::fromString($text);
    }

    public function testTheMessageShowsTheTextRefused(): void
    {
        $this->expectExceptionMessageIsOrContains('"spring" is not a world date: write 1420-03-15, 1420-03, 1420, 142X or 14XX, then ~, ? or % if needed.');

        WorldDate::fromString('spring');
    }

    public function testAYearOfZeroIsWrittenWithoutASign(): void
    {
        $this->expectExceptionMessageIsOrContains('"-0-01-01" is not a world date: year 0 has no sign.');

        WorldDate::fromString('-0-01-01');
    }

    public function testADecadeOrACenturyIsNamedFromAnyOfItsYears(): void
    {
        self::assertSame('142X', WorldDate::decade(1429)->toString());
        self::assertSame('142X', WorldDate::decade(1420)->toString());
        self::assertSame('-142X', WorldDate::decade(-1429)->toString());
        self::assertSame('-143X', WorldDate::decade(-1430)->toString());
        self::assertSame('-1X', WorldDate::decade(-10)->toString());
        self::assertSame('-0X', WorldDate::decade(-9)->toString());
        self::assertSame('0X', WorldDate::decade(0)->toString());
        self::assertSame('14XX', WorldDate::century(1499)->toString());
        self::assertSame('-14XX', WorldDate::century(-1499)->toString());
        self::assertSame('-15XX', WorldDate::century(-1500)->toString());
        self::assertSame('-0XX', WorldDate::century(-99)->toString());
        self::assertSame('-1XX', WorldDate::century(-100)->toString());
        self::assertSame('0XX', WorldDate::century(99)->toString());
    }

    /**
     * @return iterable<string, array{callable(): WorldDate, string}>
     */
    public static function refusedValues(): iterable
    {
        yield 'year' => [static fn (): WorldDate => WorldDate::inYear(1_000_001), 'A world year lies from -1000000 to 1000000; it is 1000001.'];
        yield 'first year' => [static fn (): WorldDate => WorldDate::inYear(-1_000_001), 'A world year lies from -1000000 to 1000000; it is -1000001.'];
        yield 'month' => [static fn (): WorldDate => WorldDate::month(1, 101), 'A world month lies from 1 to 100; it is 101.'];
        yield 'month 0' => [static fn (): WorldDate => WorldDate::month(1, 0), 'A world month lies from 1 to 100; it is 0.'];
        yield 'day' => [static fn (): WorldDate => WorldDate::day(1, 1, 1001), 'A world day lies from 1 to 1000; it is 1001.'];
        yield 'day 0' => [static fn (): WorldDate => WorldDate::day(1, 1, 0), 'A world day lies from 1 to 1000; it is 0.'];
        yield 'decade' => [static fn (): WorldDate => WorldDate::decade(1_000_001), 'A world year lies from -1000000 to 1000000; it is 1000001.'];
        yield 'century' => [static fn (): WorldDate => WorldDate::century(-1_000_001), 'A world year lies from -1000000 to 1000000; it is -1000001.'];
    }

    /**
     * @param callable(): WorldDate $build
     */
    #[DataProvider('refusedValues')]
    public function testAValueOutOfItsBoundsIsRefused(callable $build, string $message): void
    {
        $this->expectException(InvalidLarpTimeline::class);
        $this->expectExceptionMessageIsOrContains($message);

        $build();
    }

    public function testTheBoundsThemselvesAreAccepted(): void
    {
        self::assertSame(1_000_000, WorldDate::inYear(1_000_000)->year);
        self::assertSame(-1_000_000, WorldDate::inYear(-1_000_000)->year);
        self::assertSame(100, WorldDate::month(1, 100)->month);
        self::assertSame(1, WorldDate::month(1, 1)->month);
        self::assertSame(1000, WorldDate::day(1, 1, 1000)->day);
        self::assertSame(1, WorldDate::day(1, 1, 1)->day);
    }

    public function testOnlyADayNeitherApproximateNorUncertainIsExact(): void
    {
        self::assertTrue(WorldDate::day(1420, 3, 15)->isExact());
        self::assertFalse(WorldDate::day(1420, 3, 15)->isBlurred());
        self::assertFalse(WorldDate::day(1420, 3, 15)->flagged(true, false)->isExact());
        self::assertFalse(WorldDate::day(1420, 3, 15)->flagged(false, true)->isExact());
        self::assertFalse(WorldDate::month(1420, 3)->isExact());
        self::assertTrue(WorldDate::month(1420, 3)->isBlurred());
        self::assertSame('1420-03-15%', WorldDate::day(1420, 3, 15)->flagged(true, true)->toString());
    }

    public function testADayCoversOneDay(): void
    {
        $span = WorldDate::fromString('1-01-01')->range(World::calendar());

        self::assertSame(0, $span->first->number);
        self::assertSame(0, $span->last->number);
        self::assertSame(1, $span->days());
        self::assertSame('reckoning', $span->first->calendar);
    }

    public function testAMonthCoversItsDays(): void
    {
        $span = WorldDate::month(1, 4)->range(World::calendar());

        self::assertSame([60, 89], [$span->first->number, $span->last->number]);
        self::assertSame(30, $span->days());
        self::assertTrue($span->contains(World::day(1, 4, 1)));
        self::assertTrue($span->contains(World::day(1, 4, 30)));
        self::assertFalse($span->contains(World::day(1, 2, 30)));
        self::assertFalse($span->contains(World::day(1, 5, 1)));
    }

    public function testAMonthWithDaysOnlyInLeapYearsCoversItsDayThen(): void
    {
        $span = WorldDate::month(4, 3)->range(World::calendar());

        self::assertSame(1, $span->days());
        self::assertSame(World::day(4, 3, 1)->number, $span->first->number);
    }

    public function testAMonthWithoutDaysThatYearIsRefused(): void
    {
        $this->expectExceptionMessageIsOrContains('The month 3 of the year 1 of the calendar "reckoning" has no days.');

        WorldDate::month(1, 3)->range(World::calendar());
    }

    public function testAYearCoversItsDays(): void
    {
        $common = WorldDate::inYear(1)->range(World::calendar());
        $leap = WorldDate::inYear(4)->range(World::calendar());

        self::assertSame([0, 119], [$common->first->number, $common->last->number]);
        self::assertSame(121, $leap->days());
    }

    public function testAYearSkipsTheMonthsWithoutDaysAtItsEdges(): void
    {
        $common = WorldDate::inYear(1)->range(World::sparse());
        $leap = WorldDate::inYear(4)->range(World::sparse());

        self::assertSame(10, $common->days());
        self::assertSame(World::sparse()->day(1, 2, 1)->number, $common->first->number);
        self::assertSame(World::sparse()->day(1, 2, 10)->number, $common->last->number);
        self::assertSame(12, $leap->days());
        self::assertSame(World::sparse()->day(4, 1, 1)->number, $leap->first->number);
    }

    public function testADecadeAndACenturyCoverTheirYears(): void
    {
        $calendar = World::calendar();

        self::assertSame([$calendar->day(1420, 1, 1)->number, $calendar->day(1429, 5, 30)->number], $this->numbers(WorldDate::decade(1420)->range($calendar)));
        self::assertSame([$calendar->day(-1429, 1, 1)->number, $calendar->day(-1420, 5, 30)->number], $this->numbers(WorldDate::decade(-1420)->range($calendar)));
        self::assertSame([$calendar->day(-9, 1, 1)->number, $calendar->day(-1, 5, 30)->number], $this->numbers(WorldDate::decade(-1)->range($calendar)));
        self::assertSame([$calendar->day(1400, 1, 1)->number, $calendar->day(1499, 5, 30)->number], $this->numbers(WorldDate::century(1400)->range($calendar)));
        self::assertSame([$calendar->day(-1499, 1, 1)->number, $calendar->day(-1400, 5, 30)->number], $this->numbers(WorldDate::century(-1400)->range($calendar)));
        self::assertSame([$calendar->day(-99, 1, 1)->number, $calendar->day(-1, 5, 30)->number], $this->numbers(WorldDate::century(-1)->range($calendar)));
        self::assertSame([$calendar->day(0, 1, 1)->number, $calendar->day(9, 5, 30)->number], $this->numbers(WorldDate::decade(0)->range($calendar)));
        self::assertSame([$calendar->day(0, 1, 1)->number, $calendar->day(99, 5, 30)->number], $this->numbers(WorldDate::century(0)->range($calendar)));
    }

    public function testTheLastDecadeAndCenturyAreCutAtTheLastYear(): void
    {
        $calendar = World::calendar();
        $last = $calendar->day(1_000_000, 5, 30)->number;

        self::assertSame([$calendar->day(1_000_000, 1, 1)->number, $last], $this->numbers(WorldDate::decade(1_000_000)->range($calendar)));
        self::assertSame([$calendar->day(1_000_000, 1, 1)->number, $last], $this->numbers(WorldDate::century(1_000_000)->range($calendar)));
        self::assertSame([$calendar->day(-1_000_000, 1, 1)->number, $calendar->day(-1_000_000, 5, 30)->number], $this->numbers(WorldDate::decade(-1_000_000)->range($calendar)));
        self::assertSame([$calendar->day(-1_000_000, 1, 1)->number, $calendar->day(-1_000_000, 5, 30)->number], $this->numbers(WorldDate::century(-1_000_000)->range($calendar)));
    }

    public function testADayTheCalendarLacksIsRefusedWithItsCause(): void
    {
        try {
            WorldDate::day(1420, 1, 31)->range(World::calendar());
            self::fail('A day the calendar lacks was read.');
        } catch (InvalidLarpTimeline $invalidLarpTimeline) {
            self::assertSame('The calendar "reckoning" does not hold the world date 1420-01-31: The month 1 of the year 1420 has days 1 to 30; 31 is not one.', $invalidLarpTimeline->getMessage());
            self::assertInstanceOf(FantasyCalendarException::class, $invalidLarpTimeline->getPrevious());
        }
    }

    public function testAMonthTheCalendarLacksIsRefused(): void
    {
        $this->expectException(InvalidLarpTimeline::class);

        WorldDate::month(1420, 6)->range(World::calendar());
    }

    /**
     * @return array{int, int}
     */
    private function numbers(Span $span): array
    {
        return [$span->first->number, $span->last->number];
    }
}
