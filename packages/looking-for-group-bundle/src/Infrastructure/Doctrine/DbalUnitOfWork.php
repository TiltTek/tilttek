<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Infrastructure\Doctrine;

use Closure;
use Doctrine\DBAL\Connection;
use Override;
use Tilttek\LookingForGroupBundle\Domain\Contract\UnitOfWork;

/**
 * One transaction of the connection of the tables, a savepoint when the application's is open. It covers the listings
 * and responses of phil/matchmaking-bundle when they live on the same connection.
 */
final readonly class DbalUnitOfWork implements UnitOfWork
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function run(Closure $writes): mixed
    {
        return $this->connection->transactional(static fn (): mixed => $writes());
    }
}
