<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Domain\Exception;

use RuntimeException;
use Throwable;
use Tilttek\LookingForGroup\Exception\LookingForGroupExceptionInterface;

/**
 * A row of a looking-for-group table holds a value the bundle never writes: edited by hand, or by another version. Its
 * message names the table and the column, never the value, which may be a member's own words.
 */
final class StoredRowUnreadable extends RuntimeException implements LookingForGroupExceptionInterface
{
    public static function column(string $table, string $column, ?Throwable $previous = null): self
    {
        return new self(\sprintf('The column "%s" of a row of "%s" holds a value looking-for-group does not write.', $column, $table), previous: $previous);
    }

    /**
     * Each value reads, but together they make no post the library accepts.
     */
    public static function row(string $table, Throwable $previous): self
    {
        return new self(\sprintf('A row of "%s" holds values looking-for-group does not write.', $table), previous: $previous);
    }
}
