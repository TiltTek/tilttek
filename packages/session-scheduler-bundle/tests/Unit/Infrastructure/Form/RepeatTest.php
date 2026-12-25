<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Infrastructure\Form;

use DateTimeImmutable;
use DateTimeZone;
use Phil\Recurrence\RecurrenceRule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\Repeat;
use Tilttek\SessionSchedulerBundle\Infrastructure\Form\WallClock;

#[CoversClass(Repeat::class)]
#[CoversClass(WallClock::class)]
final class RepeatTest extends TestCase
{
    /**
     * @return iterable<string, array{Repeat, string, string}>
     */
    public static function rules(): iterable
    {
        yield 'every week' => [Repeat::Weekly, '2027-03-05', 'FREQ=WEEKLY'];
        yield 'every two weeks' => [Repeat::TwoWeeks, '2027-03-05', 'FREQ=WEEKLY;INTERVAL=2'];
        yield 'every three weeks' => [Repeat::ThreeWeeks, '2027-03-05', 'FREQ=WEEKLY;INTERVAL=3'];
        yield 'every four weeks' => [Repeat::FourWeeks, '2027-03-05', 'FREQ=WEEKLY;INTERVAL=4'];
        yield 'the first Friday' => [Repeat::MonthWeekday, '2027-03-05', 'FREQ=MONTHLY;BYDAY=1FR'];
        yield 'the seventh is in the first week' => [Repeat::MonthWeekday, '2027-03-07', 'FREQ=MONTHLY;BYDAY=1SU'];
        yield 'the eighth in the second' => [Repeat::MonthWeekday, '2027-03-08', 'FREQ=MONTHLY;BYDAY=2MO'];
        yield 'the fourth Sunday' => [Repeat::MonthWeekday, '2027-03-28', 'FREQ=MONTHLY;BYDAY=4SU'];
        yield 'the fifth is the last' => [Repeat::MonthWeekday, '2027-04-30', 'FREQ=MONTHLY;BYDAY=-1FR'];
        yield 'the same day' => [Repeat::MonthDay, '2027-01-31', 'FREQ=MONTHLY'];
    }

    #[DataProvider('rules')]
    public function testEachChoiceIsReadBackFromTheRuleItWrites(Repeat $repeat, string $start, string $rule): void
    {
        $start = new DateTimeImmutable($start.' 19:00');
        $kept = RecurrenceRule::parse('FREQ=DAILY');

        foreach ([[null, $rule], [new DateTimeImmutable('2027-12-31'), $rule]] as [$until, $expected]) {
            $written = $repeat->rule($start, $until, $kept);

            self::assertSame($repeat, Repeat::of($written, $start));
            self::assertSame($until?->format('Y-m-d'), $written->until?->format('Y-m-d'));
            self::assertSame($until instanceof DateTimeImmutable, $written->untilIsDate);
            self::assertSame($expected, implode(';', array_filter(explode(';', (string) $written), static fn (string $part): bool => !str_starts_with($part, 'UNTIL='))));
        }
    }

    public function testAnyOtherRuleIsKept(): void
    {
        $start = new DateTimeImmutable('2027-03-05 19:00');

        foreach (['FREQ=DAILY', 'FREQ=WEEKLY;INTERVAL=5', 'FREQ=WEEKLY;COUNT=10', 'FREQ=WEEKLY;UNTIL=20271231T030000Z', 'FREQ=MONTHLY;BYDAY=2FR', 'FREQ=WEEKLY;BYDAY=MO,FR'] as $rule) {
            self::assertSame(Repeat::Kept, Repeat::of(RecurrenceRule::parse($rule), $start), $rule);
        }

        self::assertNotContains(Repeat::Kept, Repeat::offered());
        self::assertCount(\count(Repeat::cases()) - 1, Repeat::offered());
    }

    public function testARuleOfItsOwnChangesByItsLastDayOnly(): void
    {
        $start = new DateTimeImmutable('2027-03-05 19:00');
        $day = new DateTimeImmutable('2027-06-30');
        $other = new DateTimeImmutable('2027-07-31');
        $rule = static fn (string $kept, ?DateTimeImmutable $until): string => (string) Repeat::Kept->rule($start, $until, RecurrenceRule::parse($kept));
        $own = 'FREQ=MONTHLY;INTERVAL=2;BYDAY=MO,FR;BYMONTH=3,5;BYSETPOS=1;WKST=SU';
        $parts = static function (string $rule): array {
            $parts = explode(';', $rule);
            sort($parts);

            return $parts;
        };

        // A count, or an end at a moment, stays while the field is left empty.
        self::assertSame('FREQ=WEEKLY;COUNT=10', $rule('FREQ=WEEKLY;COUNT=10', null));
        self::assertSame($parts('FREQ=WEEKLY;UNTIL=20270630T030000Z'), $parts($rule('FREQ=WEEKLY;UNTIL=20270630T030000Z', null)));
        self::assertSame($parts($own.';UNTIL=20270630'), $parts($rule($own.';UNTIL=20270630', $day)));
        // Another day replaces them, and none takes the day away.
        self::assertSame($parts('FREQ=WEEKLY;UNTIL=20270630'), $parts($rule('FREQ=WEEKLY;COUNT=10', $day)));
        self::assertSame($parts('FREQ=WEEKLY;UNTIL=20270630'), $parts($rule('FREQ=WEEKLY;UNTIL=20270630T030000Z', $day)));
        self::assertSame($parts($own.';UNTIL=20270731'), $parts($rule($own.';UNTIL=20270630', $other)));
        self::assertSame($parts($own), $parts($rule($own.';UNTIL=20270630', null)));
        self::assertSame($parts('FREQ=MONTHLY;BYMONTHDAY=1,15;UNTIL=20270731'), $parts($rule('FREQ=MONTHLY;BYMONTHDAY=1,15', $other)));
    }

    public function testTheClockOfTheWallIsThatOfTheSeries(): void
    {
        $toronto = new DateTimeZone('America/Toronto');
        $moment = static fn (string $typed): string => WallClock::moment(new DateTimeImmutable($typed, new DateTimeZone('UTC')), $toronto)->format(\DATE_ATOM);

        self::assertSame('2027-03-05T19:00:30-05:00', $moment('2027-03-05 19:00:30'));
        self::assertSame('2027-03-14T03:30:00-04:00', $moment('2027-03-14 02:30'), 'an hour the clocks skip is the next one');
        self::assertSame('2027-11-07T01:30:00-04:00', $moment('2027-11-07 01:30'), 'an hour they go through twice is the first');

        $shown = WallClock::shown(new DateTimeImmutable('2027-03-05 19:00:30', $toronto));

        self::assertSame(['2027-03-05T19:00:30+00:00', 'UTC'], [$shown->format(\DATE_ATOM), $shown->getTimezone()->getName()]);
    }
}
