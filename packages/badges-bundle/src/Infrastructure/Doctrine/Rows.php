<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use LogicException;
use Tilttek\BadgesBundle\Infrastructure\Exception\IdentifierTaken;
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
     * @throws IdentifierTaken
     */
    public static function assertFree(Connection $connection, string $table, string $condition, array $parameters, array $types = []): void
    {
        if (false !== $connection->fetchOne(\sprintf('SELECT 1 FROM %s WHERE %s', $table, $condition), $parameters, $types)) {
            throw new IdentifierTaken();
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

    /**
     * The insertion that locks the row until the end of the transaction, whether it writes it or finds it there. One
     * statement: two processes that insert, then lock what they found, would wait for each other on MySQL.
     */
    public static function taking(AbstractPlatform $platform, string $into, string $unique, string $table, string $column): string
    {
        return 'INSERT INTO '.$into.match (true) {
            $platform instanceof AbstractMySQLPlatform => \sprintf(' ON DUPLICATE KEY UPDATE %1$s = %1$s', $column),
            $platform instanceof PostgreSQLPlatform, $platform instanceof SQLitePlatform => \sprintf(' ON CONFLICT (%s) DO UPDATE SET %2$s = %3$s.%2$s', $unique, $column, $table),
            default => throw new LogicException('A row is locked on MySQL, MariaDB, PostgreSQL and SQLite only: give the badges a store of your own.'),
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
