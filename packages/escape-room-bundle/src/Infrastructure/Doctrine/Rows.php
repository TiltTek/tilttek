<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Query\QueryBuilder;
use Tilttek\EscapeRoom\Exception\InvalidRoom;
use UnexpectedValueException;

/**
 * What the stores share: the insertion that writes nothing when its row is already there, the reading that locks its
 * rows, and the reading of the values a row holds. Moments are written by the type `datetime_utc_immutable`, which stores them in UTC, to the second,
 * and are read back in UTC.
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
     * Refuses a key whose row is another's: the condition, written with `near()`, finds it.
     *
     * @param list<mixed> $parameters
     *
     * @throws InvalidRoom
     */
    public static function assertFree(Connection $connection, string $table, string $condition, array $parameters): void
    {
        if (false !== $connection->fetchOne(\sprintf('SELECT 1 FROM %s WHERE %s', $table, $condition), $parameters)) {
            throw InvalidRoom::because('An identifier that differs by final spaces only is already kept, and MySQL and MariaDB take the two for the same: give each its own.');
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
     * The query, made to lock the rows it reads until the end of the transaction; as it is on SQLite, which has no such
     * clause and lets one transaction write at a time.
     */
    public static function locking(QueryBuilder $query, AbstractPlatform $platform): QueryBuilder
    {
        return $platform instanceof SQLitePlatform ? $query : $query->forUpdate();
    }

    /**
     * A moment written by `datetime_utc_immutable`, read back in UTC.
     */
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

    public static function optionalText(mixed $value): ?string
    {
        return null === $value ? null : self::text($value);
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

    /**
     * A boolean, as each driver gives it back: a boolean, 0 or 1, or their text.
     */
    public static function flag(mixed $value): bool
    {
        return match ($value) {
            true, 1, '1', 't', 'true' => true,
            false, 0, '0', 'f', 'false' => false,
            default => throw new UnexpectedValueException(\sprintf('A boolean column holds %s.', get_debug_type($value))),
        };
    }
}
