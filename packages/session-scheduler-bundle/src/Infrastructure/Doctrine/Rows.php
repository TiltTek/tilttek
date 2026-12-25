<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Phil\Recurrence\Exception\RecurrenceException;
use Phil\Recurrence\RecurrenceRule;
use Throwable;
use Tilttek\SessionScheduler\Exception\InvalidSchedule;
use Tilttek\SessionScheduler\Reply;
use Tilttek\SessionScheduler\SessionStatus;

/**
 * The values of a row as the drivers give them, checked: a row changed by something else than the bundle is refused.
 *
 * @internal
 */
final class Rows
{
    private function __construct()
    {
    }

    public static function integer(mixed $value): int
    {
        if (\is_int($value)) {
            return $value;
        }

        // Some drivers give every column as text.
        if (\is_string($value) && 1 === preg_match('/^-?\d{1,18}$/D', $value)) {
            return (int) $value;
        }

        throw InvalidSchedule::because('A column of the schedule holds an integer.');
    }

    public static function boolean(mixed $value): bool
    {
        return match ($value) {
            true, 1, '1', 't' => true,
            false, 0, '0', 'f' => false,
            default => throw InvalidSchedule::because('A column of the schedule holds a boolean.'),
        };
    }

    public static function text(mixed $value): string
    {
        return \is_string($value) ? $value : throw InvalidSchedule::because('A column of the schedule holds a text.');
    }

    public static function nullableText(mixed $value): ?string
    {
        return null === $value ? null : self::text($value);
    }

    public static function status(mixed $value): SessionStatus
    {
        return SessionStatus::tryFrom(self::text($value)) ?? throw InvalidSchedule::because('A row of the sessions holds an unknown status.');
    }

    public static function reply(mixed $value): Reply
    {
        return Reply::tryFrom(self::text($value)) ?? throw InvalidSchedule::because('A row of the replies holds an unknown one.');
    }

    public static function rule(mixed $value): RecurrenceRule
    {
        try {
            return RecurrenceRule::parse(self::text($value));
        } catch (RecurrenceException) {
            throw InvalidSchedule::because('A row of the series holds a recurrence rule.');
        }
    }

    /**
     * The moment kept in UTC, which the types of Doctrine would read in the default time zone, in the time zone kept beside
     * it.
     */
    public static function moment(mixed $value, AbstractPlatform $platform, mixed $zone = 'UTC'): DateTimeImmutable
    {
        $moment = DateTimeImmutable::createFromFormat($platform->getDateTimeFormatString(), self::text($value), new DateTimeZone('UTC'));

        if (false === $moment) {
            throw InvalidSchedule::because('A column of the schedule holds a date.');
        }

        try {
            return $moment->setTimezone(new DateTimeZone(self::text($zone)));
        } catch (Throwable) {
            throw InvalidSchedule::because('A column of the schedule holds a time zone.');
        }
    }

    /**
     * A moment to compare with those of the tables, kept to the second.
     */
    public static function utc(DateTimeInterface $moment): DateTimeImmutable
    {
        return DateTimeImmutable::createFromInterface($moment)->setTimezone(new DateTimeZone('UTC'));
    }

    /**
     * The first second at or after a moment, for the start of a window that includes it.
     */
    public static function second(DateTimeInterface $moment): DateTimeImmutable
    {
        $utc = self::utc($moment);

        return '000000' === $utc->format('u') ? $utc : $utc->setTimestamp($utc->getTimestamp() + 1);
    }

    /**
     * A moment to keep: the tables hold no fraction of a second, which would give back another start than the one kept.
     */
    public static function kept(DateTimeInterface $moment): DateTimeImmutable
    {
        return '000000' === $moment->format('u') ? self::utc($moment) : throw InvalidSchedule::because('A session starts on a whole second.');
    }

    /**
     * The start of a session as the reminders keep it: `20270312T233000Z`.
     */
    public static function stamp(DateTimeInterface $moment): string
    {
        return self::utc($moment)->format('Ymd\THis\Z');
    }
}
