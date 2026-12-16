<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Tests\Unit\Fixture;

use Closure;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\Driver\Middleware\AbstractConnectionMiddleware;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Doctrine\DBAL\Driver\Statement;
use Override;
use SensitiveParameter;
use Tilttek\JournalBundle\Infrastructure\Doctrine\JournalTables;

/**
 * Another request that writes between the two queries of a read: the closure runs before the blocks are selected, as
 * many times as given, on a connection without a snapshot.
 */
final class Interleaved implements Middleware
{
    /** @var Closure(): void|null */
    private ?Closure $writer = null;

    private int $times = 0;

    /**
     * @param Closure(): void $writer
     */
    public function before(Closure $writer, int $times = 1): void
    {
        $this->writer = $writer;
        $this->times = $times;
    }

    public function runIfArmed(string $sql): void
    {
        if (!$this->writer instanceof Closure || 0 === $this->times || !str_starts_with($sql, 'SELECT ') || !str_contains($sql, 'FROM '.JournalTables::BLOCKS)) {
            return;
        }

        --$this->times;
        ($this->writer)();
    }

    #[Override]
    public function wrap(Driver $driver): Driver
    {
        $interleaved = $this;

        return new class($driver, $interleaved) extends AbstractDriverMiddleware {
            public function __construct(Driver $driver, private readonly Interleaved $interleaved)
            {
                parent::__construct($driver);
            }

            #[Override]
            public function connect(#[SensitiveParameter] array $params): Connection
            {
                $interleaved = $this->interleaved;

                return new class(parent::connect($params), $interleaved) extends AbstractConnectionMiddleware {
                    public function __construct(Connection $connection, private readonly Interleaved $interleaved)
                    {
                        parent::__construct($connection);
                    }

                    #[Override]
                    public function prepare(string $sql): Statement
                    {
                        $this->interleaved->runIfArmed($sql);

                        return parent::prepare($sql);
                    }
                };
            }
        };
    }
}
