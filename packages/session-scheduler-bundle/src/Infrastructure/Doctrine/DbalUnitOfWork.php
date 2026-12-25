<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\RetryableException;
use Override;
use Tilttek\SessionScheduler\Exception\ScheduleConflict;
use Tilttek\SessionSchedulerBundle\Application\Contract\UnitOfWork;

/**
 * A work in a transaction of the connection that holds the tables. Inside a transaction of the application, a deadlock
 * goes through as the exception of Doctrine: the application starts its whole transaction over.
 */
final readonly class DbalUnitOfWork implements UnitOfWork
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function run(callable $work): mixed
    {
        $alone = !$this->connection->isTransactionActive();

        try {
            return Atomic::run($this->connection, $work);
        } catch (RetryableException $retryableException) {
            throw $alone ? ScheduleConflict::changed('The schedule') : $retryableException;
        }
    }
}
