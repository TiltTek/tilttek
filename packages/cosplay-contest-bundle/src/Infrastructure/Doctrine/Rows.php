<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use JsonException;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;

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

        throw InvalidCosplayContest::because('A column of the contests holds an integer.');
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
            default => throw InvalidCosplayContest::because('A column of the contests holds a boolean.'),
        };
    }

    public static function text(mixed $value): string
    {
        return \is_string($value) ? $value : throw InvalidCosplayContest::because('A column of the contests holds a text.');
    }

    /**
     * A text to keep: PostgreSQL takes no null character, and its driver cuts the text there without a word.
     *
     * @throws InvalidCosplayContest
     */
    public static function kept(string $value): string
    {
        return str_contains($value, "\0") ? throw InvalidCosplayContest::because('A text of a contest holds no null character.') : $value;
    }

    public static function nullableText(mixed $value): ?string
    {
        return null === $value ? null : self::text($value);
    }

    /**
     * The moment kept in UTC, which the types of Doctrine would read in the default time zone.
     */
    public static function moment(mixed $value, AbstractPlatform $platform): DateTimeImmutable
    {
        $moment = DateTimeImmutable::createFromFormat($platform->getDateTimeFormatString(), self::text($value), new DateTimeZone('UTC'));

        return false === $moment ? throw InvalidCosplayContest::because('A column of the contests holds a date.') : $moment;
    }

    public static function nullableMoment(mixed $value, AbstractPlatform $platform): ?DateTimeImmutable
    {
        return null === $value ? null : self::moment($value, $platform);
    }

    public static function utc(?DateTimeImmutable $moment): ?DateTimeImmutable
    {
        return $moment?->setTimezone(new DateTimeZone('UTC'));
    }

    /**
     * @param array<mixed> $value
     */
    public static function json(array $value): string
    {
        return json_encode($value, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return array<mixed>
     */
    public static function decoded(mixed $value): array
    {
        try {
            $decoded = json_decode(self::text($value), true, 16, \JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $decoded = null;
        }

        return \is_array($decoded) ? $decoded : throw InvalidCosplayContest::because('A column of the contests holds a list or a map in JSON.');
    }
}
