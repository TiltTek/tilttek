<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Application;

use DateTimeImmutable;
use DateTimeZone;
use Phil\Recurrence\RecurrenceRule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\SessionScheduler\Series;
use Tilttek\SessionScheduler\Session;
use Tilttek\SessionSchedulerBundle\Application\SeriesSession;
use Tilttek\SessionSchedulerBundle\Application\SessionCalendar;

#[CoversClass(SessionCalendar::class)]
final class SessionCalendarTest extends TestCase
{
    public function testEachSessionIsAnEventOfOneFile(): void
    {
        $file = $this->file(['a' => 'The crypt', 'b' => 'The tower'], static fn (SeriesSession $read): string => 'https://example.org/sessions/'.$read->session->id);
        $lines = explode("\r\n", str_replace("\r\n ", '', $file));

        self::assertSame(['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Tilttek//tilttek/session-scheduler-bundle//EN', 'CALSCALE:GREGORIAN', 'BEGIN:VEVENT'], \array_slice($lines, 0, 5));
        self::assertSame(['END:VEVENT', 'END:VCALENDAR', ''], \array_slice($lines, -3));
        self::assertSame(1, substr_count($file, 'BEGIN:VCALENDAR'));
        self::assertSame(2, substr_count($file, "\r\nBEGIN:VEVENT\r\n"));
        self::assertSame(2, substr_count($file, "\r\nEND:VEVENT\r\n"));
        self::assertContains('UID:tilttek-a', $lines);
        self::assertContains('SEQUENCE:4', $lines);
        self::assertContains('SUMMARY:The crypt', $lines);
        self::assertContains('DTSTART:20270306T000000Z', $lines);
        self::assertContains('DTEND:20270306T013000Z', $lines);
        self::assertStringContainsString('https://example.org/sessions/b', implode("\n", $lines));
    }

    public function testATitleCannotCloseItsEvent(): void
    {
        $title = "Crypt\r\nEND:VEVENT\r\nEND:VCALENDAR\r\nBEGIN:VEVENT\r\n".str_repeat('é', 1000);
        $file = $this->file(['a' => $title], static fn (): string => 'https://example.org/');

        self::assertSame(1, preg_match_all('/^BEGIN:VEVENT\r$/m', $file));
        self::assertSame(1, preg_match_all('/^END:VEVENT\r$/m', $file));
        self::assertSame(1, preg_match_all('/^END:VCALENDAR\r$/m', $file));
        self::assertTrue(mb_check_encoding($file, 'UTF-8'));

        foreach (explode("\r\n", $file) as $line) {
            self::assertLessThanOrEqual(75, \strlen($line));
        }
    }

    public function testAHostNoCalendarReachesGivesTheSessionsWithoutTheirLinks(): void
    {
        foreach (['http://127.0.0.1/s', 'http://app/s'] as $address) {
            $file = $this->file(['a' => 'The crypt'], static fn (): string => $address);

            self::assertStringContainsString('SUMMARY:The crypt', $file);
            self::assertStringNotContainsString("\r\nURL", $file, $address);
        }

        foreach (['http://app.test/s', 'http://localhost/s'] as $address) {
            self::assertStringContainsString("\r\nURL:".$address."\r\n", $this->file(['a' => 'The crypt'], static fn (): string => $address));
        }
    }

    public function testNoSessionIsAnEmptyCalendar(): void
    {
        self::assertSame("BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Tilttek//tilttek/session-scheduler-bundle//EN\r\nCALSCALE:GREGORIAN\r\nEND:VCALENDAR\r\n", $this->file([], static fn (): string => ''));
    }

    /**
     * @param array<string, string>           $titles
     * @param callable(SeriesSession): string $address
     */
    private function file(array $titles, callable $address): string
    {
        $start = new DateTimeImmutable('2027-03-05 19:00', new DateTimeZone('America/Toronto'));
        $series = new Series('s1', 'camp', 'gm', $start, RecurrenceRule::parse('FREQ=WEEKLY'), []);
        $sessions = array_map(static fn (string $id): SeriesSession => new SeriesSession(new Session($id, 's1', $start, 90, version: 4), $series), array_keys($titles));

        return SessionCalendar::file($sessions, new DateTimeImmutable('2027-03-01 12:00 UTC'), static fn (SeriesSession $read): string => $titles[$read->session->id], $address);
    }
}
