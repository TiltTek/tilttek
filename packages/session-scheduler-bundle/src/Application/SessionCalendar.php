<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Application;

use DateTimeImmutable;
use Phil\CalendarSync\ICalendar\ICalendarWriter;
use Phil\CalendarSync\OutboundEvent;
use Phil\Url\Exception\InvalidUrl;
use Phil\Url\Url;

/**
 * Sessions as one iCalendar file (RFC 5545). Each event is written by the writer of `phil/calendar-sync`, which writes a
 * file of one event: its `VEVENT` is taken from it.
 *
 * @internal
 */
final class SessionCalendar
{
    public const string PRODUCT = '-//Tilttek//tilttek/session-scheduler-bundle//EN';

    private const string BEGIN = "BEGIN:VEVENT\r\n";

    private const string END = "END:VEVENT\r\n";

    private function __construct()
    {
    }

    /**
     * @param list<SeriesSession>             $sessions
     * @param callable(SeriesSession): string $title
     * @param callable(SeriesSession): string $address  the absolute address of the session's page
     */
    public static function file(array $sessions, DateTimeImmutable $stamp, callable $title, callable $address): string
    {
        $events = '';

        foreach ($sessions as $read) {
            $session = $read->session;
            $file = ICalendarWriter::event(new OutboundEvent(
                // The same event each time it is read, moved rather than repeated once the session is.
                'tilttek-'.$session->id,
                mb_substr($title($read), 0, OutboundEvent::MAX_TITLE),
                $session->startsAt,
                $session->endsAt(),
                url: self::url($address($read)),
                sequence: $session->version,
            ), $stamp, self::PRODUCT);
            // The texts have their line breaks escaped: a line that ends the event is its end.
            $start = (int) strpos($file, self::BEGIN);
            $events .= substr($file, $start, (int) strrpos($file, self::END) + \strlen(self::END) - $start);
        }

        return "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:".self::PRODUCT."\r\nCALSCALE:GREGORIAN\r\n".$events."END:VCALENDAR\r\n";
    }

    /**
     * None for an application served from an IP address or a single name, which `phil/url` refuses: the sessions are
     * worth reading without their links.
     */
    private static function url(string $address): ?Url
    {
        try {
            return Url::fromString($address, true);
        } catch (InvalidUrl) {
            return null;
        }
    }
}
