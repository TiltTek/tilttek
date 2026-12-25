<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DeadlockException;
use Throwable;

/**
 * A work kept whole or not at all: in a transaction of its own, or behind a savepoint of the one under way.
 *
 * `Connection::transactional()` is not nested: on a deadlock MySQL ends the whole transaction with its savepoints, so that
 * rolling back to one fails, hides the deadlock and leaves the connection at the wrong level.
 *
 * @internal
 */
final class Atomic
{
    private function __construct()
    {
    }

    /**
     * @template T
     *
     * @param callable(): T $work
     *
     * @return T
     */
    public static function run(Connection $connection, callable $work): mixed
    {
        if (!$connection->isTransactionActive()) {
            return $connection->transactional(static fn (): mixed => $work());
        }

        $savepoint = 'tilttek_session_scheduler_'.sodium_bin2hex(random_bytes(4));
        $connection->createSavepoint($savepoint);

        try {
            $result = $work();
        } catch (Throwable $throwable) {
            if ($throwable instanceof DeadlockException) {
                // What the application wrote before is lost too: its transaction must not look committed.
                $connection->setRollbackOnly();
            }

            if (!$connection->isRollbackOnly()) {
                $connection->rollbackSavepoint($savepoint);
            }

            throw $throwable;
        }

        $connection->releaseSavepoint($savepoint);

        return $result;
    }
}
