<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Tilttek\PlayLog\Exception\InvalidPlay;
use Tilttek\PlayLog\Result;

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

        throw InvalidPlay::because('A column of the play log holds an integer.');
    }

    public static function nullableInteger(mixed $value): ?int
    {
        return null === $value ? null : self::integer($value);
    }

    public static function boolean(mixed $value): bool
    {
        return match ($value) {
            true, 1, '1', 't' => true,
            false, 0, '0', 'f' => false,
            default => throw InvalidPlay::because('A column of the play log holds a boolean.'),
        };
    }

    public static function text(mixed $value): string
    {
        return \is_string($value) ? $value : throw InvalidPlay::because('A column of the play log holds a text.');
    }

    public static function nullableText(mixed $value): ?string
    {
        return null === $value ? null : self::text($value);
    }

    public static function result(mixed $value): Result
    {
        return Result::tryFrom(self::text($value)) ?? throw InvalidPlay::because('A row of the play log holds an unknown result.');
    }

    /**
     * The moment kept in UTC, which the types of Doctrine would read in the default time zone.
     */
    public static function moment(mixed $value, AbstractPlatform $platform): ?DateTimeImmutable
    {
        if (null === $value) {
            return null;
        }

        $moment = DateTimeImmutable::createFromFormat($platform->getDateTimeFormatString(), self::text($value), new DateTimeZone('UTC'));

        return false === $moment ? throw InvalidPlay::because('A column of the play log holds a date.') : $moment;
    }

    public static function utc(?DateTimeImmutable $moment): ?DateTimeImmutable
    {
        return $moment?->setTimezone(new DateTimeZone('UTC'));
    }
}
