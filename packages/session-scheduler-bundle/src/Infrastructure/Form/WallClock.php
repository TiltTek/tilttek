<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Form;

use DateTimeImmutable;
use DateTimeZone;

/**
 * What a member types and reads in a field of a date: the time on the wall of the series, whatever the time zone of the
 * server. The field carries it as if it were UTC.
 *
 * @internal
 */
final class WallClock
{
    private const string FORMAT = 'Y-m-d H:i:s';

    private function __construct()
    {
    }

    /**
     * The moment the clock of the time zone shows the time typed.
     */
    public static function moment(DateTimeImmutable $typed, DateTimeZone $zone): DateTimeImmutable
    {
        return new DateTimeImmutable($typed->format(self::FORMAT), $zone);
    }

    /**
     * What the clock of a moment's own time zone shows.
     */
    public static function shown(DateTimeImmutable $moment): DateTimeImmutable
    {
        return new DateTimeImmutable($moment->format(self::FORMAT), new DateTimeZone('UTC'));
    }
}
