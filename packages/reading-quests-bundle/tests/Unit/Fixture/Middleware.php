<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Unit\Fixture;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\AbstractException;
use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\Middleware\AbstractConnectionMiddleware;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Doctrine\DBAL\Driver\Middleware\AbstractStatementMiddleware;
use Doctrine\DBAL\Driver\Middleware as MiddlewareInterface;
use Doctrine\DBAL\Driver\Result;
use Doctrine\DBAL\Driver\Statement;
use Override;
use SensitiveParameter;

/**
 * Another process at the next statement that starts with the armed prefix: `lock()` answers it as SQLite answers a
 * database locked by another writer, which Doctrine raises as a retryable exception; `unmatched()` runs nothing and
 * reports no row, as a driver that counts the rows an `UPDATE` changed reports a row left unchanged.
 */
final class Middleware implements MiddlewareInterface
{
    public ?string $prefix = null;

    public bool $locks = false;

    /**
     * @var list<string> every statement prepared, in order
     */
    public array $prepared = [];

    /**
     * Starts the list of the statements over.
     */
    public function forget(): void
    {
        $this->prepared = [];
    }

    public function lock(string $prefix): void
    {
        $this->prefix = $prefix;
        $this->locks = true;
    }

    public function unmatched(string $prefix): void
    {
        $this->prefix = $prefix;
        $this->locks = false;
    }

    /**
     * Whether `$sql` is the statement armed for, disarming it then.
     */
    public function fires(string $sql): bool
    {
        $this->prepared[] = $sql;

        if (null === $this->prefix || !str_starts_with($sql, $this->prefix)) {
            return false;
        }

        $this->prefix = null;

        return true;
    }

    #[Override]
    public function wrap(Driver $driver): Driver
    {
        $middleware = $this;

        return new class($driver, $middleware) extends AbstractDriverMiddleware {
            public function __construct(Driver $driver, private readonly Middleware $middleware)
            {
                parent::__construct($driver);
            }

            #[Override]
            public function connect(#[SensitiveParameter] array $params): Connection
            {
                return new class(parent::connect($params), $this->middleware) extends AbstractConnectionMiddleware {
                    public function __construct(Connection $connection, private readonly Middleware $middleware)
                    {
                        parent::__construct($connection);
                    }

                    #[Override]
                    public function prepare(string $sql): Statement
                    {
                        if (!$this->middleware->fires($sql)) {
                            return parent::prepare($sql);
                        }

                        if ($this->middleware->locks) {
                            throw new class('database is locked') extends AbstractException {};
                        }

                        return new class(parent::prepare($sql)) extends AbstractStatementMiddleware {
                            #[Override]
                            public function execute(): Result
                            {
                                return new NoRow();
                            }
                        };
                    }
                };
            }
        };
    }
}
