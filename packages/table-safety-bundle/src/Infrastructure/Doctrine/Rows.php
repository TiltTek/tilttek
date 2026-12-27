<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Tilttek\TableSafety\Exception\InvalidAnswer;
use UnexpectedValueException;

/**
 * What the stores share: the reading of the values a row holds. Dates are written in UTC, to the second; answers and
 * settings as JSON objects.
 */
final class Rows
{
    private function __construct()
    {
    }

    /**
     * The condition of a column equal to a text, given twice. MySQL's `utf8mb4_bin` ignores the spaces that end a text:
     * without the lengths, `member:ann ` would equal `member:ann`.
     */
    public static function same(string $column): string
    {
        return \sprintf('%1$s = ? AND LENGTH(%1$s) = LENGTH(?)', $column);
    }

    /**
     * Refuses a key whose row is another's: called once the row of the very key is deleted, any row the condition still
     * finds, compared without the lengths, differs by final spaces only.
     *
     * @param list<mixed>                $parameters
     * @param list<ParameterType|string> $types
     *
     * @throws InvalidAnswer
     */
    public static function assertFree(Connection $connection, string $table, string $condition, array $parameters, array $types = []): void
    {
        if (false !== $connection->fetchOne(\sprintf('SELECT 1 FROM %s WHERE %s', $table, $condition), $parameters, $types)) {
            throw InvalidAnswer::because('An identifier that differs by final spaces only is already kept, and MySQL and MariaDB take the two for the same: give each its own.');
        }
    }

    public static function utc(DateTimeImmutable $date): DateTimeImmutable
    {
        return $date->setTimezone(new DateTimeZone('UTC'));
    }

    /**
     * The microseconds since the epoch of a moment, which orders the moments of one second.
     */
    public static function microseconds(DateTimeImmutable $date): int
    {
        return (int) $date->format('Uu');
    }

    public static function date(mixed $value): DateTimeImmutable
    {
        return new DateTimeImmutable(self::text($value), new DateTimeZone('UTC'));
    }

    /**
     * A count, which a driver may give as an integer or as a string of digits.
     */
    public static function integer(mixed $value): int
    {
        if (\is_int($value)) {
            return $value;
        }

        if (\is_string($value) && 1 === preg_match('/^\d+$/D', $value)) {
            return (int) $value;
        }

        throw new UnexpectedValueException(\sprintf('An integer column holds %s.', get_debug_type($value)));
    }

    public static function text(mixed $value): string
    {
        if (!\is_string($value)) {
            throw new UnexpectedValueException(\sprintf('A text column holds %s.', get_debug_type($value)));
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed> $value
     */
    public static function json(array $value): string
    {
        return json_encode((object) $value, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_PRESERVE_ZERO_FRACTION);
    }

    /**
     * @return array<array-key, mixed>
     */
    public static function decode(mixed $value): array
    {
        $decoded = json_decode(self::text($value), true, 32, \JSON_THROW_ON_ERROR);

        if (!\is_array($decoded)) {
            throw new UnexpectedValueException('A JSON column holds no object.');
        }

        return $decoded;
    }
}
