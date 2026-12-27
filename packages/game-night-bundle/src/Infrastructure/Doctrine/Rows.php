<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Tilttek\GameNight\Exception\InvalidNight;
use Tilttek\GameNight\NightStatus;
use Tilttek\GameNight\RegistrationStatus;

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

        throw InvalidNight::because('A column of the game nights holds an integer.');
    }

    public static function boolean(mixed $value): bool
    {
        return match ($value) {
            true, 1, '1', 't' => true,
            false, 0, '0', 'f' => false,
            default => throw InvalidNight::because('A column of the game nights holds a boolean.'),
        };
    }

    public static function text(mixed $value): string
    {
        return \is_string($value) ? $value : throw InvalidNight::because('A column of the game nights holds a text.');
    }

    public static function nullableText(mixed $value): ?string
    {
        return null === $value ? null : self::text($value);
    }

    public static function night(mixed $value): NightStatus
    {
        return NightStatus::tryFrom(self::text($value)) ?? throw InvalidNight::because('A row of the game nights holds an unknown status.');
    }

    public static function registration(mixed $value): RegistrationStatus
    {
        return RegistrationStatus::tryFrom(self::text($value)) ?? throw InvalidNight::because('A row of the sign-ups holds an unknown status.');
    }

    /**
     * The moment kept in UTC, which the types of Doctrine would read in the default time zone.
     */
    public static function moment(mixed $value, AbstractPlatform $platform): DateTimeImmutable
    {
        $moment = DateTimeImmutable::createFromFormat($platform->getDateTimeFormatString(), self::text($value), new DateTimeZone('UTC'));

        return false === $moment ? throw InvalidNight::because('A column of the game nights holds a date.') : $moment;
    }

    public static function utc(DateTimeImmutable $moment): DateTimeImmutable
    {
        return $moment->setTimezone(new DateTimeZone('UTC'));
    }
}
