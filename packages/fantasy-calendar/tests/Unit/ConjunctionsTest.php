<?php

declare(strict_types=1);

namespace Tilttek\FantasyCalendar\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tilttek\FantasyCalendar\Conjunctions;
use Tilttek\FantasyCalendar\Exception\InvalidCalendar;
use Tilttek\FantasyCalendar\Exception\OutOfRange;
use Tilttek\FantasyCalendar\Limits;
use Tilttek\FantasyCalendar\Moon;
use Tilttek\FantasyCalendar\Phase;

#[CoversClass(Moon::class)]
#[CoversClass(Conjunctions::class)]
#[CoversClass(Limits::class)]
final class ConjunctionsTest extends TestCase
{
    public function testTwoMoonsAreFullTogetherOnTheDaysTheirCyclesMeet(): void
    {
        // Full on day 4 then every 6 days, and on day 2 then every 8 days.
        $first = new Moon('first', 'First', 6, 1, 1);
        $second = new Moon('second', 'Second', 8, 1, -2);
        $together = $first->nextTogether($second, 0, count: 3);

        self::assertSame([10, 34, 58], $together->days);
        self::assertSame(10, $together->first());
        self::assertFalse($together->never);
        self::assertSame(Limits::CONJUNCTION_SEARCH - 1, $together->until);
        self::assertSame([10], $second->nextTogether($first, 0)->days);
        self::assertSame([10], $first->nextTogether($second, 10)->days);
        self::assertSame([34], $first->nextTogether($second, 11)->days);
        self::assertSame([-14], $first->nextTogether($second, -20)->days);
    }

    public function testTwoMoonsWhoseCyclesNeverMeetAreNeverFullTogether(): void
    {
        // The second is full on day 3 then every 8 days: always odd, while the first is always even.
        $together = new Moon('first', 'First', 6, 1, 1)->nextTogether(new Moon('second', 'Second', 8, 1, -1), 100, count: 5);

        self::assertSame([], $together->days);
        self::assertNull($together->first());
        self::assertTrue($together->never);
        self::assertSame(100 + Limits::CONJUNCTION_SEARCH - 1, $together->until);
    }

    public function testAPhaseOneMoonSkipsIsNeverShared(): void
    {
        $quick = new Moon('quick', 'Quick', 2);
        $slow = new Moon('slow', 'Slow', 28);

        self::assertTrue($quick->nextTogether($slow, 0, Phase::FirstQuarter)->never);
        self::assertTrue($slow->nextTogether($quick, 0, Phase::FirstQuarter)->never);
        self::assertSame([0], $quick->nextTogether($slow, 0, Phase::New)->days);
    }

    public function testBeyondThePeriodSearchedTheAnswerIsOnlyNoneSoFar(): void
    {
        // Full on even days, and on odd days for the first 250 000 days, then on neither for a while.
        $together = new Moon('two', 'Two', 2, 1, 1)->nextTogether(Moon::ofDecimalCycle('drift', 'Drift', '2.000001'), 0);

        self::assertSame([], $together->days);
        self::assertFalse($together->never);
        self::assertSame(Limits::CONJUNCTION_SEARCH - 1, $together->until);
    }

    public function testTheLastDaySearchedIsSearched(): void
    {
        // Both full on even days from day 1 750 002 only, the last day of a search from day 750 003.
        $together = new Moon('two', 'Two', 2, 1, 1)->nextTogether(Moon::ofDecimalCycle('drift', 'Drift', '2.000001'), 750_003);

        self::assertSame([1_750_002], $together->days);
        self::assertSame(1_750_002, $together->until);
    }

    public function testAPeriodOfExactlyTheSearchIsSearchedWhole(): void
    {
        // Common periods of 1 000 000 and 1 000 003 days, with a moon of a day, always new.
        $long = new Moon('long', 'Long', 1_000_000, 101);
        $daily = new Moon('daily', 'Daily', 1);

        self::assertTrue($long->nextTogether($daily, 0)->never);
        self::assertFalse(new Moon('longer', 'Longer', 1_000_003, 101)->nextTogether($daily, 0)->never);
    }

    public function testFractionalCyclesMeetToo(): void
    {
        $red = new Moon('red', 'Red', 25, 2, 0);
        $moon = Moon::ofDecimalCycle('moon', 'Moon', '29.530588', 3);
        $together = $red->nextTogether($moon, 0, count: 4);

        self::assertCount(4, $together->days);

        foreach ($together->days as $day) {
            self::assertSame(Phase::Full, $red->phaseOn($day));
            self::assertSame(Phase::Full, $moon->phaseOn($day));
        }
    }

    /**
     * @return iterable<string, array{int, int, int, int, int, int, int}>
     */
    public static function pairs(): iterable
    {
        for ($seed = 1; $seed <= 60; ++$seed) {
            $random = new Randomizer(new Mt19937($seed));

            yield 'seed '.$seed => [$random->getInt(1, 60), $random->getInt(1, 4), $random->getInt(-30, 30), $random->getInt(1, 60), $random->getInt(1, 4), $random->getInt(-30, 30), $random->getInt(-200, 200)];
        }
    }

    /**
     * Every answer is compared with a day-by-day search over three periods of the two moons, enough for three days.
     */
    #[DataProvider('pairs')]
    public function testTheAnswerIsTheDayByDaySearch(int $firstCycle, int $firstDenominator, int $firstNew, int $secondCycle, int $secondDenominator, int $secondNew, int $from): void
    {
        $first = new Moon('a', 'A', max($firstCycle, $firstDenominator), $firstDenominator, $firstNew);
        $second = new Moon('b', 'B', max($secondCycle, $secondDenominator), $secondDenominator, $secondNew);

        foreach (Phase::cases() as $phase) {
            $expected = [];

            for ($day = $from; $day < $from + 3 * $first->cycleNumerator * $second->cycleNumerator && \count($expected) < 3; ++$day) {
                if ($phase === $first->phaseOn($day) && $phase === $second->phaseOn($day)) {
                    $expected[] = $day;
                }
            }

            $together = $first->nextTogether($second, $from, $phase, 3);
            self::assertSame($expected, $together->days, $phase->value);
            self::assertSame([] === $expected, $together->never, $phase->value);
        }
    }

    public function testTheBoundsOfASearch(): void
    {
        $moon = new Moon('m', 'M', 6);

        self::assertCount(Limits::CONJUNCTIONS, $moon->nextTogether($moon, Limits::DAY, count: Limits::CONJUNCTIONS)->days);
        self::assertSame([-Limits::DAY + 5], $moon->nextTogether($moon, -Limits::DAY)->days);
    }

    /**
     * @return iterable<string, array{int, int, InvalidCalendar|OutOfRange}>
     */
    public static function refusals(): iterable
    {
        yield 'no day' => [0, 0, InvalidCalendar::because('The number of days two moons share a phase lies from 1 to 100; it is 0.')];
        yield 'too many days' => [0, 101, InvalidCalendar::because('The number of days two moons share a phase lies from 1 to 100; it is 101.')];
        yield 'too late' => [Limits::DAY + 1, 1, OutOfRange::because('A day lies from -200000000000 to 200000000000; it is 200000000001.')];
        yield 'too early' => [-Limits::DAY - 1, 1, OutOfRange::because('A day lies from -200000000000 to 200000000000; it is -200000000001.')];
    }

    #[DataProvider('refusals')]
    public function testASearchOutOfBoundsIsRefused(int $from, int $count, InvalidCalendar|OutOfRange $refusal): void
    {
        $this->expectExceptionObject($refusal);

        new Moon('m', 'M', 6)->nextTogether(new Moon('n', 'N', 8), $from, count: $count);
    }
}
