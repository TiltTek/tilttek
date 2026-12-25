<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Form;

use DateTimeImmutable;
use Phil\Recurrence\Frequency;
use Phil\Recurrence\RecurrenceRule;
use Phil\Recurrence\Weekday;
use Phil\Recurrence\WeekdayNum;

/**
 * How often a table meets, among the rules the form writes. An application may give a series any other rule, which the
 * form keeps, but for its last day.
 *
 * @internal
 */
enum Repeat: string
{
    case Weekly = 'weekly';
    case TwoWeeks = 'two_weeks';
    case ThreeWeeks = 'three_weeks';
    case FourWeeks = 'four_weeks';

    /** The same weekday of the month as the first session: the second Friday, or the last from the fifth on. */
    case MonthWeekday = 'month_weekday';

    /** The same day of the month as the first session; a month without it has no session. */
    case MonthDay = 'month_day';

    /** The rule the series has, which is none of the others. */
    case Kept = 'kept';

    /**
     * The rules the form offers to every series.
     *
     * @return list<self>
     */
    public static function offered(): array
    {
        return [self::Weekly, self::TwoWeeks, self::ThreeWeeks, self::FourWeeks, self::MonthWeekday, self::MonthDay];
    }

    public static function of(RecurrenceRule $rule, DateTimeImmutable $start): self
    {
        $until = $rule->untilIsDate ? $rule->until : null;

        return array_find(self::offered(), static fn (self $repeat): bool => (string) $repeat->rule($start, $until, $rule) === (string) $rule) ?? self::Kept;
    }

    /**
     * @param ?DateTimeImmutable $until the last day a session may be on
     * @param RecurrenceRule     $kept  the rule the series has
     */
    public function rule(DateTimeImmutable $start, ?DateTimeImmutable $until, RecurrenceRule $kept): RecurrenceRule
    {
        $ends = $until instanceof DateTimeImmutable;

        return match ($this) {
            self::Weekly => RecurrenceRule::of(Frequency::Weekly, until: $until, untilIsDate: $ends),
            self::TwoWeeks => RecurrenceRule::of(Frequency::Weekly, 2, until: $until, untilIsDate: $ends),
            self::ThreeWeeks => RecurrenceRule::of(Frequency::Weekly, 3, until: $until, untilIsDate: $ends),
            self::FourWeeks => RecurrenceRule::of(Frequency::Weekly, 4, until: $until, untilIsDate: $ends),
            self::MonthWeekday => RecurrenceRule::of(Frequency::Monthly, until: $until, untilIsDate: $ends, byDay: [self::weekday($start)]),
            self::MonthDay => RecurrenceRule::of(Frequency::Monthly, until: $until, untilIsDate: $ends),
            self::Kept => self::ending($kept, $until),
        };
    }

    /**
     * The rule as it is, or ended on the day typed when that is another one than the form showed.
     */
    private static function ending(RecurrenceRule $kept, ?DateTimeImmutable $until): RecurrenceRule
    {
        $shown = $kept->untilIsDate ? $kept->until : null;

        if ($until?->format('Y-m-d') === $shown?->format('Y-m-d')) {
            return $kept;
        }

        return RecurrenceRule::of($kept->frequency, $kept->interval, null, $until, $until instanceof DateTimeImmutable, $kept->byDay, $kept->byMonthDay, $kept->byMonth, $kept->bySetPos, $kept->weekStart);
    }

    private static function weekday(DateTimeImmutable $start): WeekdayNum
    {
        $place = intdiv((int) $start->format('j') - 1, 7) + 1;

        return new WeekdayNum(Weekday::of($start), 5 === $place ? -1 : $place);
    }
}
