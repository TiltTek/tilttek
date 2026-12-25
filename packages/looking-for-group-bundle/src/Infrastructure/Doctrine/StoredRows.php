<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Infrastructure\Doctrine;

use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use JsonException;
use Tilttek\LookingForGroupBundle\Domain\Exception\StoredRowUnreadable;

/**
 * How the stores write a row and read its values back, refusing any value the bundle does not write.
 *
 * @internal
 */
final class StoredRows
{
    private const string INSTANT = 'Y-m-d H:i:s';

    private function __construct()
    {
    }

    /**
     * An `INSERT`, and whether it wrote the row: the key refuses one that is there already. It runs in a transaction of
     * its own, a savepoint when the application's is open, so that the refusal does not abort the application's
     * transaction on PostgreSQL.
     *
     * @param non-empty-literal-string     $table
     * @param array<literal-string, mixed> $row
     * @param array<string, string>        $types the Doctrine types of the values that are not strings nor integers
     */
    public static function insert(Connection $connection, string $table, array $row, array $types = []): bool
    {
        try {
            $connection->transactional(static fn (Connection $transaction): int|string => $transaction->insert($table, $row, $types));
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        return true;
    }

    /**
     * An `UPDATE`; when no row exists yet, an `INSERT`; and when a concurrent request inserted it first, or MySQL counted
     * no change for a row that held these values, the `UPDATE` again.
     *
     * @param non-empty-literal-string      $table
     * @param array<literal-string, string> $key
     * @param array<literal-string, mixed>  $values
     * @param array<string, string>         $types  the Doctrine types of the values that are not strings nor integers
     */
    public static function upsert(Connection $connection, string $table, array $key, array $values, array $types = []): void
    {
        if ($connection->update($table, $values, $key, $types) > 0) {
            return;
        }

        if (!self::insert($connection, $table, $key + $values, $types)) {
            $connection->update($table, $values, $key, $types);
        }
    }

    /**
     * @param list<mixed> $values
     */
    public static function json(array $values): string
    {
        return json_encode($values, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function text(array $row, string $column, string $table): string
    {
        $value = $row[$column] ?? null;

        if (!\is_string($value)) {
            throw StoredRowUnreadable::column($table, $column);
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function textOrNull(array $row, string $column, string $table): ?string
    {
        return null === ($row[$column] ?? null) ? null : self::text($row, $column, $table);
    }

    /**
     * An instant as the tables keep it: UTC, to the second.
     */
    public static function writeInstant(DateTimeImmutable $instant): string
    {
        return $instant->setTimezone(new DateTimeZone('UTC'))->format(self::INSTANT);
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function instant(array $row, string $column, string $table): DateTimeImmutable
    {
        $stored = substr(self::text($row, $column, $table), 0, 19);
        $instant = DateTimeImmutable::createFromFormat(self::INSTANT, $stored, new DateTimeZone('UTC'));

        // PHP reads the 31st of February as a day of March: only an instant that writes back as it was stored is one.
        return $instant instanceof DateTimeImmutable && $instant->format(self::INSTANT) === $stored ? $instant : throw StoredRowUnreadable::column($table, $column);
    }

    /**
     * An integer, which some drivers hand back as a string of digits.
     *
     * @param array<string, mixed> $row
     */
    public static function integer(array $row, string $column, string $table): int
    {
        $value = $row[$column] ?? null;

        if (\is_string($value) && 1 === preg_match('/^-?\d{1,18}$/D', $value)) {
            return (int) $value;
        }

        if (!\is_int($value)) {
            throw StoredRowUnreadable::column($table, $column);
        }

        return $value;
    }

    /**
     * A boolean, which PostgreSQL hands back as one and the other drivers as 0 or 1, an integer or a string.
     *
     * @param array<string, mixed> $row
     */
    public static function boolean(array $row, string $column, string $table): bool
    {
        $value = $row[$column] ?? null;

        return match ($value) {
            true, 1, '1' => true,
            false, 0, '0' => false,
            default => throw StoredRowUnreadable::column($table, $column),
        };
    }

    /**
     * A JSON list of the column, each item checked by the caller.
     *
     * @param array<string, mixed> $row
     *
     * @return list<mixed>
     */
    public static function list(array $row, string $column, string $table): array
    {
        try {
            $list = json_decode(self::text($row, $column, $table), flags: \JSON_THROW_ON_ERROR);
        } catch (JsonException $jsonException) {
            throw StoredRowUnreadable::column($table, $column, $jsonException);
        }

        if (!\is_array($list) || !array_is_list($list)) {
            throw StoredRowUnreadable::column($table, $column);
        }

        return $list;
    }

    /**
     * A JSON list of strings.
     *
     * @param array<string, mixed> $row
     *
     * @return list<string>
     */
    public static function strings(array $row, string $column, string $table): array
    {
        $list = self::list($row, $column, $table);

        foreach ($list as $item) {
            if (!\is_string($item)) {
                throw StoredRowUnreadable::column($table, $column);
            }
        }

        /** @var list<string> $list */
        return $list;
    }
}
