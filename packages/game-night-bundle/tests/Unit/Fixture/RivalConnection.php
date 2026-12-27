<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Unit\Fixture;

use Closure;
use Doctrine\DBAL\Connection;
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

    /** @var list<string> the statements read */
    public array $read = [];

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
        $connection->read = [];

        return $connection;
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
        $this->read[] = $query;

        if ($this->reads instanceof Closure) {
            ($this->reads)($query);
        }

        return parent::fetchAllAssociative($query, $params, $types);
    }

    private function write(string $table): void
    {
        $this->written[] = $table;

        if ($this->failure instanceof Throwable) {
            throw $this->failure;
        }
    }
}
