<?php

declare(strict_types=1);

namespace Tilttek\Progression\Tests\Unit\Streak;

use DateTimeImmutable;
use DateTimeZone;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Activity\Activity;
use Tilttek\Progression\Exception\InvalidProgression;
use Tilttek\Progression\ProgressionProjection;
use Tilttek\Progression\Store\InMemoryStreakStore;
use Tilttek\Progression\Streak\ContextDayStart;
use Tilttek\Progression\Streak\ContextTimezone;
use Tilttek\Progression\Streak\FixedDayStart;
use Tilttek\Progression\Streak\StreakKeeper;
use Tilttek\Progression\Streak\StreakRules;
use Tilttek\Progression\Streak\StreakState;
use Tilttek\Progression\Streak\StreakUnit;
use Tilttek\Progression\Tests\Unit\Fixture\Kit;
use Tilttek\Progression\Tests\Unit\ProgressionProjectionTest;

#[CoversClass(StreakUnit::class)]
#[CoversClass(FixedDayStart::class)]
#[CoversClass(ContextDayStart::class)]
#[CoversClass(StreakKeeper::class)]
#[CoversClass(StreakState::class)]
#[CoversClass(ProgressionProjection::class)]
final class DayStartTest extends TestCase
{
    private const string CLUB = 'America/Toronto';

    private const int NOVEMBER_2 = 20759;

    public function testADayThatStartsAtFourKeepsTheNightWithTheEveningBefore(): void
    {
        $toronto = new DateTimeZone(self::CLUB);

        // 01:00 and 03:59 on 3 November in Toronto still belong to the 2nd; 04:00 starts the 3rd.
        self::assertSame(self::NOVEMBER_2, StreakUnit::Day->index(new DateTimeImmutable('2026-11-03 06:00 UTC'), $toronto, 240));
        self::assertSame(self::NOVEMBER_2, StreakUnit::Day->index(new DateTimeImmutable('2026-11-03 08:59:59 UTC'), $toronto, 240));
        self::assertSame(self::NOVEMBER_2 + 1, StreakUnit::Day->index(new DateTimeImmutable('2026-11-03 09:00 UTC'), $toronto, 240));
        self::assertSame(self::NOVEMBER_2 + 1, StreakUnit::Day->index(new DateTimeImmutable('2026-11-03 06:00 UTC'), $toronto));
        self::assertSame(self::NOVEMBER_2 + 1, StreakUnit::Day->index(new DateTimeImmutable('2026-11-03 06:00 UTC'), $toronto, 0));
        self::assertSame(self::NOVEMBER_2, StreakUnit::Day->index(new DateTimeImmutable('2026-11-03 04:59 UTC'), $toronto, 1));
        self::assertSame(self::NOVEMBER_2 + 1, StreakUnit::Day->index(new DateTimeImmutable('2026-11-03 09:30 UTC'), $toronto, 240));
        self::assertSame(self::NOVEMBER_2 + 1, StreakUnit::Day->index(new DateTimeImmutable('2026-11-04 04:59 UTC'), $toronto, 1439));
    }

    #[DataProvider('wrongMinutes')]
    public function testADayIsNotReadFromAStartOutsideTheDay(int $minutes): void
    {
        $this->expectException(InvalidProgression::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('A day starts 0 to 1439 minutes after midnight; %d is not.', $minutes));

        StreakUnit::Day->index(new DateTimeImmutable('2026-11-03 06:00 UTC'), new DateTimeZone('UTC'), $minutes);
    }

    public function testTheWallClockDecidesOnTheDayTheClocksChange(): void
    {
        $toronto = new DateTimeZone(self::CLUB);

        // 1 November 2026, the clocks go back at 02:00: 03:30 EST is still before 04:00, after 4 h 30 of the day.
        self::assertSame('2026-10-31', StreakUnit::Day->label(StreakUnit::Day->index(new DateTimeImmutable('2026-11-01 08:30 UTC'), $toronto, 240)));
        self::assertSame('2026-11-01', StreakUnit::Day->label(StreakUnit::Day->index(new DateTimeImmutable('2026-11-01 09:00 UTC'), $toronto, 240)));
    }

    public function testAWeekStartsAtTheStartOfItsMonday(): void
    {
        $toronto = new DateTimeZone(self::CLUB);

        // Monday 9 November at 03:00 in Toronto still belongs to the week of the 2nd.
        self::assertSame('2026-W45', StreakUnit::Week->label(StreakUnit::Week->index(new DateTimeImmutable('2026-11-09 08:00 UTC'), $toronto, 240)));
        self::assertSame('2026-W46', StreakUnit::Week->label(StreakUnit::Week->index(new DateTimeImmutable('2026-11-09 08:00 UTC'), $toronto)));
        self::assertSame('2026-W46', StreakUnit::Week->label(StreakUnit::Week->index(new DateTimeImmutable('2026-11-09 09:00 UTC'), $toronto, 240)));
    }

    /**
     * @return iterable<string, array{string, int|null}>
     */
    public static function times(): iterable
    {
        yield 'midnight' => ['00:00', 0];
        yield 'four' => ['04:00', 240];
        yield 'evening' => ['19:30', 1170];
        yield 'twenty past eight' => ['20:15', 1215];
        yield 'last minute' => ['23:59', 1439];
        yield 'hour 24' => ['24:00', null];
        yield 'one digit' => ['4:00', null];
        yield 'minute 60' => ['04:60', null];
        yield 'seconds' => ['04:00:00', null];
        yield 'line after' => ["04:00\n", null];
        yield 'text before' => ['at 04:00', null];
        yield 'nothing' => ['', null];
    }

    #[DataProvider('times')]
    public function testATimeIsWrittenHoursAndMinutes(string $time, ?int $minutes): void
    {
        self::assertSame($minutes, StreakUnit::minutes($time));
    }

    public function testAFixedDayStart(): void
    {
        $activity = Activity::of('k1', 'member:1', 'game.played', new DateTimeImmutable('2026-11-03 06:00 UTC'));

        self::assertSame(0, new FixedDayStart()->dayStartFor($activity));
        self::assertSame(240, FixedDayStart::at('04:00')->dayStartFor($activity));
        self::assertSame(1439, new FixedDayStart(1439)->minutes);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function wrongMinutes(): iterable
    {
        yield 'before midnight' => [-1];
        yield 'a whole day' => [1440];
    }

    #[DataProvider('wrongMinutes')]
    public function testADayStartOutsideTheDayIsRefused(int $minutes): void
    {
        $this->expectException(InvalidProgression::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('A day starts 0 to 1439 minutes after midnight; %d is not.', $minutes));

        new FixedDayStart($minutes);
    }

    public function testADayStartWrittenWrongIsRefused(): void
    {
        $this->expectException(InvalidProgression::class);
        $this->expectExceptionMessageIsOrContains('A day starts at a time written HH:MM, from 00:00 to 23:59; "4h" is not one.');

        FixedDayStart::at('4h');
    }

    public function testTheMembersDayStartIsReadFromTheContext(): void
    {
        $resolver = new ContextDayStart('day_start', FixedDayStart::at('04:00'));
        $at = new DateTimeImmutable('2026-11-03 06:00 UTC');

        self::assertSame(330, $resolver->dayStartFor(Activity::of('k1', 'member:1', 'game.played', $at, null, 1, ['day_start' => '05:30'])));
        self::assertSame(240, $resolver->dayStartFor(Activity::of('k2', 'member:1', 'game.played', $at)));
        self::assertSame(240, $resolver->dayStartFor(Activity::of('k3', 'member:1', 'game.played', $at, null, 1, ['day_start' => '25:00'])));
        self::assertSame(240, $resolver->dayStartFor(Activity::of('k4', 'member:1', 'game.played', $at, null, 1, ['day_start' => 330])));
        self::assertSame(0, new ContextDayStart('day_start')->dayStartFor(Activity::of('k5', 'member:1', 'game.played', $at)));
    }

    public function testTheKeeperReadsTheMembersDaysFromTheStartOfTheirLastGesture(): void
    {
        $store = new InMemoryStreakStore();
        $rules = StreakRules::fromArray(['daily' => ['verbs' => ['game.played']]], 'UTC');
        $keeper = new StreakKeeper($rules, $store);
        $daily = $rules->get('daily');
        $member = ResourceReference::fromString('member:1');
        $toronto = new DateTimeZone(self::CLUB);

        // 23:00 on 2 November, then 02:00 on the 4th, in Toronto: two days in a row from 04:00, the 2nd and the 3rd.
        $keeper->record($daily, $member, 'k1', new DateTimeImmutable('2026-11-03 04:00 UTC'), $toronto, new DateTimeImmutable('2026-11-03 04:00 UTC'), true, 240);
        $keeper->record($daily, $member, 'k2', new DateTimeImmutable('2026-11-04 07:00 UTC'), $toronto, new DateTimeImmutable('2026-11-04 07:00 UTC'), true, 240);

        self::assertEquals(new StreakState('daily', $member, 2, 2, self::NOVEMBER_2, self::NOVEMBER_2 + 1, self::CLUB, 240), $store->state('daily', $member));
        self::assertSame(2, $keeper->status($daily, $member, new DateTimeImmutable('2026-11-05 08:59 UTC'))->current);
        self::assertSame(0, $keeper->status($daily, $member, new DateTimeImmutable('2026-11-05 09:00 UTC'))->current);

        self::assertTrue($keeper->freeze($daily, $member, new DateTimeImmutable('2026-11-05 08:59 UTC')));
        self::assertSame([self::NOVEMBER_2 + 2], $store->frozen('daily', $member));
        self::assertTrue($keeper->thaw($daily, $member, new DateTimeImmutable('2026-11-05 08:59 UTC')));
        self::assertSame([], $store->frozen('daily', $member));

        self::assertSame(0, $keeper->sweep(new DateTimeImmutable('2026-11-05 08:59 UTC')));
        self::assertSame(1, $keeper->sweep(new DateTimeImmutable('2026-11-05 09:00 UTC')));
        self::assertSame(240, $store->state('daily', $member)?->dayStart);
    }

    public function testBeforeAnyGestureTheDaysStartAtMidnightInTheRulesTimezone(): void
    {
        $store = new InMemoryStreakStore();
        $rules = StreakRules::fromArray(['daily' => ['verbs' => ['game.played']]], 'UTC');
        $keeper = new StreakKeeper($rules, $store);
        $member = ResourceReference::fromString('member:1');

        self::assertTrue($keeper->freeze($rules->get('daily'), $member, new DateTimeImmutable('2026-11-03 00:00 UTC')));
        self::assertSame([self::NOVEMBER_2 + 1], $store->frozen('daily', $member));
    }

    public function testTheProjectionReadsEachMembersDayStart(): void
    {
        $streaks = StreakRules::fromArray(['daily' => ['verbs' => ['game.played']]], self::CLUB);
        $kit = new Kit(ProgressionProjectionTest::tracks(), $streaks, new ContextTimezone('timezone', new DateTimeZone(self::CLUB)), dayStarts: new ContextDayStart('day_start'));
        $late = ['day_start' => '04:00'];

        $kit->record('a1', 'member:1', 'game.played', '2026-11-03 04:00', context: $late);
        $kit->record('a2', 'member:1', 'game.played', '2026-11-04 07:00', context: $late);
        $kit->record('b1', 'member:2', 'game.played', '2026-11-03 04:00');
        $kit->record('b2', 'member:2', 'game.played', '2026-11-04 07:00');

        $owl = ResourceReference::fromString('member:1');
        $lark = ResourceReference::fromString('member:2');
        self::assertSame(2, $kit->progression->streak($owl, 'daily')->current);
        self::assertSame(1, $kit->progression->streak($lark, 'daily')->current);
        self::assertSame(240, $kit->streakStore->state('daily', $owl)?->dayStart);
        self::assertSame(0, $kit->streakStore->state('daily', $lark)?->dayStart);

        $kit->projector->rebuild($kit->projection);

        self::assertSame([self::NOVEMBER_2, self::NOVEMBER_2 + 1], $kit->streakStore->units('daily', $owl));
        self::assertSame(2, $kit->progression->streak($owl, 'daily')->best);
    }
}
