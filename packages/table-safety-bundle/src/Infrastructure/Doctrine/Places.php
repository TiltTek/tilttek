<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Infrastructure\Doctrine;

use Closure;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\RetryableException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

/**
 * The places of the answers in a summary, given in the order they arrive. A unique index keeps two that arrive together
 * from sharing one: the second is written again, after the first.
 */
final class Places
{
    public const int ATTEMPTS = 10;

    private function __construct()
    {
    }

    /**
     * Runs a write that gives a place, again when another one took it meanwhile. Inside a transaction of the
     * application, which may no longer be usable or may not see the other write, the exception is the application's.
     *
     * @param Closure(Connection): void $write
     */
    public static function write(Connection $connection, Closure $write): void
    {
        if ($connection->isTransactionActive()) {
            $connection->transactional($write);

            return;
        }

        for ($attempt = 1;; ++$attempt) {
            try {
                $connection->transactional($write);

                return;
            } catch (UniqueConstraintViolationException|RetryableException $exception) {
                if (self::ATTEMPTS === $attempt) {
                    throw $exception;
                }
            }
        }
    }

    /**
     * The place after the last one of the rows with these values. The values are compared as the unique index of the
     * places compares them, final spaces ignored on MySQL: two tables it takes for one share their places.
     *
     * @param array<string, string> $rows by column
     */
    public static function next(Connection $connection, string $table, string $column, array $rows): int
    {
        $last = $connection->fetchOne(
            'SELECT MAX('.$column.') FROM '.$table.' WHERE '.implode(' AND ', array_map(static fn (string $name): string => $name.' = ?', array_keys($rows))),
            array_values($rows),
        );

        return 1 + (null === $last ? 0 : Rows::integer($last));
    }
}
