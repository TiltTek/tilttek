<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Tests\Integration;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Driver\Middleware\AbstractConnectionMiddleware;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Doctrine\DBAL\Driver\Statement;
use Override;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\ProgressionTables;

/**
 * Holds back each insertion of a shared streak: the window in which, without the lock, another process reads the
 * member's shared streaks too.
 */
final readonly class SlowSharing implements Middleware
{
    public function __construct(private int $microseconds)
    {
    }

    #[Override]
    public function wrap(Driver $driver): Driver
    {
        $microseconds = $this->microseconds;

        return new class($driver, $microseconds) extends AbstractDriverMiddleware {
            public function __construct(Driver $driver, private readonly int $microseconds)
            {
                parent::__construct($driver);
            }

            #[Override]
            public function connect(array $params): Connection
            {
                $microseconds = $this->microseconds;

                return new class(parent::connect($params), $microseconds) extends AbstractConnectionMiddleware {
                    public function __construct(Connection $connection, private readonly int $microseconds)
                    {
                        parent::__construct($connection);
                    }

                    #[Override]
                    public function prepare(string $sql): Statement
                    {
                        if (str_contains($sql, 'INTO '.ProgressionTables::SHARED)) {
                            usleep($this->microseconds);
                        }

                        return parent::prepare($sql);
                    }
                };
            }
        };
    }
}
