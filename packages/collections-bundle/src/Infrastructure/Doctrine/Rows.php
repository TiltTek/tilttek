<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use JsonException;
use Phil\Resource\ResourceReference;
use Tilttek\Collections\Exception\InvalidCollection;
use UnexpectedValueException;

/**
 * What the stores share: the insertion that writes nothing when its row is already there, and the reading of the
 * values a row holds — texts, integers, booleans, dates, lists of texts and resource references. Dates are written in
 * UTC, to the second.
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
     * @throws InvalidCollection
     */
    public static function assertFree(Connection $connection, string $table, string $condition, array $parameters): void
    {
        if (false !== $connection->fetchOne(\sprintf('SELECT 1 FROM %s WHERE %s', $table, $condition), $parameters)) {
            throw InvalidCollection::because('An identifier that differs by final spaces only is already kept, and MySQL and MariaDB take the two for the same: give each its own.');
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

    public static function reference(mixed $value): ResourceReference
    {
        return ResourceReference::fromString(self::text($value));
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

    /**
     * A boolean, as a platform returns it: a boolean, or 0 and 1 as an integer or a text.
     */
    public static function boolean(mixed $value): bool
    {
        return \is_bool($value) ? $value : 1 === self::integer($value);
    }

    /**
     * @param list<string> $texts
     */
    public static function encode(array $texts): string
    {
        return json_encode($texts, \JSON_THROW_ON_ERROR);
    }

    /**
     * @return list<string>
     */
    public static function texts(mixed $value): array
    {
        try {
            $texts = json_decode(self::text($value), true, 4, \JSON_THROW_ON_ERROR);
        } catch (JsonException $jsonException) {
            throw new UnexpectedValueException(\sprintf('A list column holds no JSON: %s.', $jsonException->getMessage()), $jsonException->getCode(), $jsonException);
        }

        if (!\is_array($texts) || !array_is_list($texts)) {
            throw new UnexpectedValueException('A list column holds no list.');
        }

        return array_map(self::text(...), $texts);
    }
}
