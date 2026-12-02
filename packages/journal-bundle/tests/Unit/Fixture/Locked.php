<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Tests\Unit\Fixture;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\AbstractException;
use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Driver\Middleware\AbstractConnectionMiddleware;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Doctrine\DBAL\Driver\Statement;
use Override;
use SensitiveParameter;
use Tilttek\JournalBundle\Infrastructure\Doctrine\JournalTables;

/**
 * Another process that holds the blocks' table: armed, the middleware answers the next insertion of a block as SQLite
 * answers a database locked by another writer, which Doctrine raises as a retryable exception.
 */
final class Locked implements Middleware
{
    public bool $armed = false;

    #[Override]
    public function wrap(Driver $driver): Driver
    {
        $locked = $this;

        return new class($driver, $locked) extends AbstractDriverMiddleware {
            public function __construct(Driver $driver, private readonly Locked $locked)
            {
                parent::__construct($driver);
            }

            #[Override]
            public function connect(#[SensitiveParameter] array $params): Connection
            {
                $locked = $this->locked;

                return new class(parent::connect($params), $locked) extends AbstractConnectionMiddleware {
                    public function __construct(Connection $connection, private readonly Locked $locked)
                    {
                        parent::__construct($connection);
                    }

                    #[Override]
                    public function prepare(string $sql): Statement
                    {
                        if ($this->locked->armed && str_starts_with($sql, 'INSERT INTO '.JournalTables::BLOCKS)) {
                            $this->locked->armed = false;

                            throw new class('database is locked') extends AbstractException {};
                        }

                        return parent::prepare($sql);
                    }
                };
            }
        };
    }
}
