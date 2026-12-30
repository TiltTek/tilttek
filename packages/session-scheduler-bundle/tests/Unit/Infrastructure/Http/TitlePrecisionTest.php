<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Infrastructure\Http;

use DateTimeImmutable;
use DateTimeZone;
use Phil\Recurrence\RecurrenceRule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionSchedulerBundle\Application\SeriesSession;
use Tilttek\SessionSchedulerBundle\Infrastructure\Http\TitlePrecision;

#[CoversClass(TitlePrecision::class)]
final class TitlePrecisionTest extends TestCase
{
    /**
     * @param list<SeriesSession> $others
     */
    #[DataProvider('neighbours')]
    public function testATitleDiffersFromThoseBesideIt(TitlePrecision $expected, array $others): void
    {
        // The second 1:30 of the night the clocks go back.
        self::assertSame($expected, TitlePrecision::among(self::read('a', '2027-11-07 06:30 UTC'), $others));
    }

    /**
     * @return iterable<string, array{TitlePrecision, list<SeriesSession>}>
     */
    public static function neighbours(): iterable
    {
        $itself = self::read('a', '2027-11-07 06:30 UTC');
        $firstHour = self::read('b', '2027-11-07 05:30 UTC');
        $evening = self::read('c', '2027-11-08 00:00 UTC');

        yield 'alone' => [TitlePrecision::Day, [$itself]];
        yield 'another day, the same one in UTC' => [TitlePrecision::Day, [self::read('b', '2027-11-07 03:30 UTC')]];
        yield 'another campaign' => [TitlePrecision::Day, [self::read('b', '2027-11-08 00:00 UTC', 'tower')]];
        yield 'later that day, already tomorrow in UTC' => [TitlePrecision::Time, [$itself, $evening]];
        yield 'the same instant in another series' => [TitlePrecision::Time, [self::read('b', '2027-11-07 06:30 UTC')]];
        yield 'the hour repeated' => [TitlePrecision::Offset, [$evening, $firstHour, $itself]];
        yield 'the hour repeated, another session after it' => [TitlePrecision::Offset, [$firstHour, $evening]];
    }

    private static function read(string $id, string $start, string $campaign = 'crypt'): SeriesSession
    {
        $startsAt = new DateTimeImmutable($start)->setTimezone(new DateTimeZone('America/Toronto'));
        $series = new Series('series', $campaign, 'gm', $startsAt, RecurrenceRule::parse('FREQ=WEEKLY'), ['ada'], 180);

        return new SeriesSession(new Session($id, 'series', $startsAt, 180), $series);
    }
}
