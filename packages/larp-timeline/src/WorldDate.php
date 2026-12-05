<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

use Tilttek\FantasyCalendar\Calendar;
use Tilttek\FantasyCalendar\Day;
use Tilttek\FantasyCalendar\Exception\FantasyCalendarException;
use Tilttek\FantasyCalendar\Limits;
use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;

/**
 * A date of the world as precisely as the organisers know it: a day, a month, a year, a decade or a century, perhaps
 * approximate, perhaps uncertain. Its text follows the spirit of EDTF: `1420-03-15`, `1420-03`, `1420`, `142X` for the
 * decade, `14XX` for the century, then `~` when approximate, `?` when uncertain, `%` when both.
 *
 * A decade or a century is named by its year nearest year 0: `142X` holds 1420 to 1429, `-142X` holds -1429 to -1420,
 * and `-0X` holds -9 to -1, year 0 belonging to `0X`.
 */
final readonly class WorldDate
{
    private const string PATTERN = '/^(-?)(\d{1,7})(?:(XX?)|-(\d{2,3})(?:-(\d{2,4}))?)?([~?%]?)$/D';

    /**
     * @param int $month from 1, or 0 when the date is known only to the year or coarser
     * @param int $day   from 1, or 0 when the date is known only to the month or coarser
     */
    private function __construct(
        public Precision $precision,
        public int $year,
        public int $month,
        public int $day,
        public bool $approximate,
        public bool $uncertain,
    ) {
    }

    /**
     * @throws InvalidLarpTimeline when a value is out of its bounds
     */
    public static function day(int $year, int $month, int $day): self
    {
        return new self(Precision::Day, self::checkYear($year), self::checkMonth($month), self::checkDay($day), false, false);
    }

    /**
     * @throws InvalidLarpTimeline when a value is out of its bounds
     */
    public static function month(int $year, int $month): self
    {
        return new self(Precision::Month, self::checkYear($year), self::checkMonth($month), 0, false, false);
    }

    /**
     * @throws InvalidLarpTimeline when the year is out of its bounds
     */
    public static function inYear(int $year): self
    {
        return self::coarse(Precision::Year, self::checkYear($year));
    }

    /**
     * The decade of any of its years: 1425 gives `142X`, -1425 gives `-142X`.
     *
     * @throws InvalidLarpTimeline when the year is out of its bounds
     */
    public static function decade(int $year): self
    {
        return self::coarse(Precision::Decade, self::nearestZero(self::checkYear($year), 10));
    }

    /**
     * The century of any of its years: 1425 gives `14XX`, -1425 gives `-14XX`.
     *
     * @throws InvalidLarpTimeline when the year is out of its bounds
     */
    public static function century(int $year): self
    {
        return self::coarse(Precision::Century, self::nearestZero(self::checkYear($year), 100));
    }

    /**
     * @throws InvalidLarpTimeline when the text is not a world date
     */
    public static function fromString(string $text): self
    {
        if (1 !== preg_match(self::PATTERN, $text, $parts)) {
            throw InvalidLarpTimeline::because(\sprintf('"%s" is not a world date: write 1420-03-15, 1420-03, 1420, 142X or 14XX, then ~, ? or %% if needed.', Text::shown($text)));
        }

        $negative = '-' === $parts[1];
        $digits = (int) $parts[2];
        $mark = $parts[6];
        $date = match (true) {
            'X' === $parts[3] => self::coarse(Precision::Decade, self::checkYear(self::named($digits, $negative, 10))),
            'XX' === $parts[3] => self::coarse(Precision::Century, self::checkYear(self::named($digits, $negative, 100))),
            '' !== $parts[5] => self::day($negative ? -$digits : $digits, (int) $parts[4], (int) $parts[5]),
            '' !== $parts[4] => self::month($negative ? -$digits : $digits, (int) $parts[4]),
            default => self::inYear($negative ? -$digits : $digits),
        };

        if ($negative && 0 === $digits && Precision::Decade !== $date->precision && Precision::Century !== $date->precision) {
            throw InvalidLarpTimeline::because(\sprintf('"%s" is not a world date: year 0 has no sign.', Text::shown($text)));
        }

        return $date->flagged('~' === $mark || '%' === $mark, '?' === $mark || '%' === $mark);
    }

    /**
     * The same date, approximate or not and uncertain or not.
     */
    public function flagged(bool $approximate, bool $uncertain): self
    {
        return new self($this->precision, $this->year, $this->month, $this->day, $approximate, $uncertain);
    }

    /**
     * The canonical text of the date, which {@see self::fromString()} reads back to the same date.
     */
    public function toString(): string
    {
        $sign = $this->year < 0 ? '-' : '';
        $text = match ($this->precision) {
            Precision::Day => \sprintf('%d-%02d-%02d', $this->year, $this->month, $this->day),
            Precision::Month => \sprintf('%d-%02d', $this->year, $this->month),
            Precision::Year => \sprintf('%d', $this->year),
            Precision::Decade => $sign.intdiv(abs($this->year), 10).'X',
            Precision::Century => $sign.intdiv(abs($this->year), 100).'XX',
        };
        $mark = match (true) {
            $this->approximate && $this->uncertain => '%',
            $this->approximate => '~',
            $this->uncertain => '?',
            default => '',
        };

        return $text.$mark;
    }

    /**
     * Known to the day, neither approximate nor uncertain.
     */
    public function isExact(): bool
    {
        return Precision::Day === $this->precision && !$this->approximate && !$this->uncertain;
    }

    /**
     * Approximate, uncertain, or covering more than a day: its days say when it may have been, not when it was.
     */
    public function isBlurred(): bool
    {
        return !$this->isExact();
    }

    /**
     * The days the date covers in the calendar of the world: one day, the days of a month, a year, a decade or a
     * century, cut at the bounds of the years of the calendar; a month without days in a year is skipped.
     *
     * @throws InvalidLarpTimeline when the calendar does not hold the date: a month or a day it lacks, a month without
     *                             days that year
     */
    public function range(Calendar $calendar): Span
    {
        try {
            return match ($this->precision) {
                Precision::Day => $this->single($calendar->day($this->year, $this->month, $this->day)),
                Precision::Month => $this->monthRange($calendar, $this->month),
                Precision::Year => new Span($this->firstDayOf($calendar, $this->year), $this->lastDayOf($calendar, $this->year)),
                Precision::Decade, Precision::Century => $this->yearsRange($calendar, Precision::Decade === $this->precision ? 10 : 100),
            };
        } catch (FantasyCalendarException $fantasyCalendarException) {
            throw InvalidLarpTimeline::because(\sprintf('The calendar "%s" does not hold the world date %s: %s', $calendar->id, $this->toString(), $fantasyCalendarException->getMessage()), $fantasyCalendarException);
        }
    }

    private function monthRange(Calendar $calendar, int $month): Span
    {
        $length = $calendar->monthLength($this->year, $month);

        if (0 === $length) {
            throw InvalidLarpTimeline::because(\sprintf('The month %d of the year %d of the calendar "%s" has no days.', $month, $this->year, $calendar->id));
        }

        return new Span($calendar->day($this->year, $month, 1), $calendar->day($this->year, $month, $length));
    }

    private function yearsRange(Calendar $calendar, int $size): Span
    {
        $first = $this->year >= 0 ? $this->year : -(intdiv(-$this->year, $size) * $size + $size - 1);
        $last = $this->year >= 0 ? $this->year + $size - 1 : $this->year;

        return new Span($this->firstDayOf($calendar, max($first, -Limits::YEAR)), $this->lastDayOf($calendar, min($last, Limits::YEAR)));
    }

    private function single(Day $day): Span
    {
        return new Span($day, $day);
    }

    private function firstDayOf(Calendar $calendar, int $year): Day
    {
        $month = 1;

        while (0 === $calendar->monthLength($year, $month)) {
            ++$month;
        }

        return $calendar->day($year, $month, 1);
    }

    private function lastDayOf(Calendar $calendar, int $year): Day
    {
        $month = \count($calendar->months);

        while (0 === $calendar->monthLength($year, $month)) {
            --$month;
        }

        return $calendar->day($year, $month, $calendar->monthLength($year, $month));
    }

    /**
     * A date known to the year or coarser, neither approximate nor uncertain.
     */
    private static function coarse(Precision $precision, int $year): self
    {
        return new self($precision, $year, 0, 0, false, false);
    }

    /**
     * The year nearest year 0 of the decade or the century written with these digits: `-0X` is -1.
     */
    private static function named(int $digits, bool $negative, int $size): int
    {
        if (!$negative) {
            return $digits * $size;
        }

        return 0 === $digits ? -1 : -$digits * $size;
    }

    /**
     * The year of a decade or a century nearest year 0: a multiple of its size, or -1 for the one just before year 0.
     */
    private static function nearestZero(int $year, int $size): int
    {
        if ($year >= 0) {
            return $year - $year % $size;
        }

        $magnitude = intdiv(-$year, $size) * $size;

        return 0 === $magnitude ? -1 : -$magnitude;
    }

    private static function checkYear(int $year): int
    {
        if ($year < -Limits::YEAR || $year > Limits::YEAR) {
            throw InvalidLarpTimeline::because(\sprintf('A world year lies from -%2$d to %2$d; it is %1$d.', $year, Limits::YEAR));
        }

        return $year;
    }

    private static function checkMonth(int $month): int
    {
        if ($month < 1 || $month > Limits::MONTHS) {
            throw InvalidLarpTimeline::because(\sprintf('A world month lies from 1 to %2$d; it is %1$d.', $month, Limits::MONTHS));
        }

        return $month;
    }

    private static function checkDay(int $day): int
    {
        if ($day < 1 || $day > Limits::MONTH_DAYS) {
            throw InvalidLarpTimeline::because(\sprintf('A world day lies from 1 to %2$d; it is %1$d.', $day, Limits::MONTH_DAYS));
        }

        return $day;
    }
}
