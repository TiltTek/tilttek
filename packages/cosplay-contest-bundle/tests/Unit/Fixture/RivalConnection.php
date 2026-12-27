<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Unit\Fixture;

use Closure;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use LogicException;
use Override;
use Throwable;

/**
 * A connection that fails when told to, that lets a rival write between two statements, and that says the savepoints it
 * sets and releases.
 */
final class RivalConnection extends Connection
{
    public ?Throwable $failure = null;

    /** @var ?Closure(string): void told of each statement read, before it runs */
    public ?Closure $reads = null;

    /** The connection says it is one of MySQL: its reads that lock are kept in `$queries`, then run without their lock. */
    public bool $speaksMySql = false;

    /** @var list<string> the reads of rows, as they were asked */
    private array $queries = [];

    /** @var list<string> the statements that read one row */
    public array $asked = [];

    /** @var list<string> the tables written to, by statement */
    public array $written = [];

    /** @var list<string> */
    public array $set = [];

    /** @var list<string> */
    public array $released = [];

    public static function sqlite(): self
    {
        $connection = Database::sqlite(self::class);
        if (!$connection instanceof self) {
            throw new LogicException('The driver manager made another connection.');
        }
        $connection->written = [];

        return $connection;
    }

    /**
     * @phpstan-impure
     */
    public function countAsked(): int
    {
        return \count($this->asked);
    }

    /**
     * The reads of rows the change makes, as they were asked.
     *
     * @return list<string>
     */
    public function readBy(callable $change): array
    {
        $this->queries = [];
        $change();

        return $this->queries;
    }

    /**
     * The tables the change writes to, by statement.
     *
     * @return list<string>
     */
    public function writtenBy(callable $change): array
    {
        $this->written = [];
        $change();

        return $this->written;
    }

    #[Override]
    public function getDatabasePlatform(): AbstractPlatform
    {
        return $this->speaksMySql ? new MySQLPlatform() : parent::getDatabasePlatform();
    }

    #[Override]
    public function createSavepoint(string $savepoint): void
    {
        $this->set[] = $savepoint;
        parent::createSavepoint($savepoint);
    }

    #[Override]
    public function releaseSavepoint(string $savepoint): void
    {
        $this->released[] = $savepoint;
        parent::releaseSavepoint($savepoint);
    }

    #[Override]
    public function insert(string $table, array $data, array $types = []): int|string
    {
        $this->write($table);

        return parent::insert($table, $data, $types);
    }

    #[Override]
    public function update(string $table, array $data, array $criteria = [], array $types = []): int|string
    {
        $this->write($table);

        return parent::update($table, $data, $criteria, $types);
    }

    #[Override]
    public function delete(string $table, array $criteria = [], array $types = []): int|string
    {
        $this->write($table);

        return parent::delete($table, $criteria, $types);
    }

    #[Override]
    public function fetchAllAssociative(string $query, array $params = [], array $types = []): array
    {
        if ($this->reads instanceof Closure) {
            ($this->reads)($query);
        }

        $this->queries[] = $query;

        return parent::fetchAllAssociative(str_replace(' FOR UPDATE', '', $query), $params, $types);
    }

    #[Override]
    public function fetchAssociative(string $query, array $params = [], array $types = []): array|false
    {
        $this->asked[] = $query;

        $this->queries[] = $query;

        return parent::fetchAssociative(str_replace(' FOR UPDATE', '', $query), $params, $types);
    }

    private function write(string $table): void
    {
        $this->written[] = $table;

        if ($this->failure instanceof Throwable) {
            throw $this->failure;
        }
    }
}
