<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Tilttek\Progression\Exception\InvalidProgression;
use UnexpectedValueException;

/**
 * What the stores share: the insertion that writes nothing when its row is already there, and the reading of the
 * values a row holds. Dates are written in UTC, to the second.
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
     * The condition of a column that differs from a text by final spaces only, on a database that ignores them.
     */
    public static function near(string $column): string
    {
        return \sprintf('%1$s = ? AND LENGTH(%1$s) <> LENGTH(?)', $column);
    }

    /**
     * Refuses a key whose row is another's: a row the condition finds — with `near()`, or without the lengths once the
     * row of the very key is deleted — differs by final spaces only.
     *
     * @param list<mixed>                              $parameters
     * @param array<int<0, max>, ParameterType|string> $types
     *
     * @throws InvalidProgression
     */
    public static function assertFree(Connection $connection, string $table, string $condition, array $parameters, array $types = []): void
    {
        if (false !== $connection->fetchOne(\sprintf('SELECT 1 FROM %s WHERE %s', $table, $condition), $parameters, $types)) {
            throw InvalidProgression::because('An identifier that differs by final spaces only is already kept, and MySQL and MariaDB take the two for the same: give each its own.');
        }
    }

    /**
     * The insertion that writes nothing when a row with the same unique columns is there, without aborting the
     * surrounding transaction: `ON CONFLICT DO NOTHING` on PostgreSQL, `INSERT IGNORE` on MySQL and MariaDB,
     * `INSERT OR IGNORE` on SQLite; elsewhere a plain insertion, whose unique violation reaches the caller.
     */
    public static function ignoring(AbstractPlatform $platform, string $into, string $unique): string
    {
        return match (true) {
            $platform instanceof PostgreSQLPlatform => 'INSERT '.$into.' ON CONFLICT ('.$unique.') DO NOTHING',
            $platform instanceof AbstractMySQLPlatform => 'INSERT IGNORE '.$into,
            $platform instanceof SQLitePlatform => 'INSERT OR IGNORE '.$into,
            default => 'INSERT '.$into,
        };
    }

    public static function utc(DateTimeImmutable $date): DateTimeImmutable
    {
        return $date->setTimezone(new DateTimeZone('UTC'));
    }

    public static function date(mixed $value): DateTimeImmutable
    {
        return new DateTimeImmutable(self::text($value), new DateTimeZone('UTC'));
    }

    public static function text(mixed $value): string
    {
        if (!\is_string($value)) {
            throw new UnexpectedValueException(\sprintf('A text column holds %s.', get_debug_type($value)));
        }

        return $value;
    }

    /**
     * The names a text column holds as a JSON list.
     *
     * @return list<string>
     */
    public static function names(mixed $value): array
    {
        $names = json_decode(self::text($value), true, 2, \JSON_THROW_ON_ERROR);

        if (!\is_array($names) || !array_is_list($names)) {
            throw new UnexpectedValueException('A list of names is not a JSON list of strings.');
        }

        return array_map(static fn (mixed $name): string => \is_string($name) ? $name : throw new UnexpectedValueException('A list of names is not a JSON list of strings.'), $names);
    }

    public static function integer(mixed $value): int
    {
        if (\is_int($value)) {
            return $value;
        }

        if (\is_string($value) && 1 === preg_match('/^-?\d+$/D', $value)) {
            return (int) $value;
        }

        throw new UnexpectedValueException(\sprintf('An integer column holds %s.', get_debug_type($value)));
    }
}
