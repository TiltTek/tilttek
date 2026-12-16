<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Unit\Fixture;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Driver\Middleware\AbstractConnectionMiddleware;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Doctrine\DBAL\Driver\Middleware\AbstractStatementMiddleware;
use Doctrine\DBAL\Driver\Result;
use Doctrine\DBAL\Driver\Statement;
use Override;
use SensitiveParameter;
use Tilttek\DiceTowerBundle\Domain\Model\TowerCursor;

/**
 * Another process that creates the cursor right after the first `UPDATE` of a cursor found no row, as two processes
 * dropping in a new tower at once would: the row it inserts is there when this process inserts its own.
 */
final readonly class CursorCreatedMeanwhile implements Middleware
{
    public function __construct(
        private string $insert,
    ) {
    }

    #[Override]
    public function wrap(Driver $driver): Driver
    {
        $insert = $this->insert;

        return new class($driver, $insert) extends AbstractDriverMiddleware {
            public function __construct(Driver $driver, private readonly string $insert)
            {
                parent::__construct($driver);
            }

            #[Override]
            public function connect(#[SensitiveParameter] array $params): Connection
            {
                $insert = $this->insert;

                return new class(parent::connect($params), $insert) extends AbstractConnectionMiddleware {
                    private bool $done = false;

                    public function __construct(private readonly Connection $connection, private readonly string $insert)
                    {
                        parent::__construct($connection);
                    }

                    #[Override]
                    public function prepare(string $sql): Statement
                    {
                        $statement = parent::prepare($sql);

                        if ($this->done || !str_starts_with($sql, 'UPDATE '.TowerCursor::TABLE)) {
                            return $statement;
                        }

                        $this->done = true;
                        $connection = $this->connection;
                        $insert = $this->insert;

                        return new class($statement, $connection, $insert) extends AbstractStatementMiddleware {
                            public function __construct(Statement $statement, private readonly Connection $connection, private readonly string $insert)
                            {
                                parent::__construct($statement);
                            }

                            #[Override]
                            public function execute(): Result
                            {
                                $result = parent::execute();
                                $this->connection->exec($this->insert);

                                return $result;
                            }
                        };
                    }
                };
            }
        };
    }
}
