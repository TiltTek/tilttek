<?php

declare(strict_types=1);

namespace Tilttek\LuckTokensBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Tilttek\LuckTokens\Exception\InvalidTokenRule;

/**
 * The values of a row as the drivers give them: an integer, or a text of digits for a driver that reads every column
 * as text; a text; values written as JSON.
 *
 * @internal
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
     * @throws InvalidTokenRule
     */
    public static function assertFree(Connection $connection, string $table, string $condition, array $parameters): void
    {
        if (false !== $connection->fetchOne(\sprintf('SELECT 1 FROM %s WHERE %s', $table, $condition), $parameters)) {
            throw InvalidTokenRule::because('An identifier that differs by final spaces only is already kept, and MySQL and MariaDB take the two for the same: give each its own.');
        }
    }

    public static function integer(mixed $value): int
    {
        if (\is_int($value)) {
            return $value;
        }

        if (\is_string($value) && 1 === preg_match('/^-?\d{1,18}$/D', $value)) {
            return (int) $value;
        }

        throw InvalidTokenRule::because('A column of the tokens holds an integer.');
    }

    public static function text(mixed $value): string
    {
        return \is_string($value) ? $value : throw InvalidTokenRule::because('A column of the tokens holds a text.');
    }

    /**
     * @return array<array-key, mixed>|null
     */
    public static function values(mixed $value): ?array
    {
        if (null === $value) {
            return null;
        }

        $values = json_decode(self::text($value), true);

        return \is_array($values) ? $values : throw InvalidTokenRule::because('A column of the tokens holds an object of JSON.');
    }
}
