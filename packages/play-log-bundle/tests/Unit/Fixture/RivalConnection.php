<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Fixture;

use Doctrine\DBAL\Connection;
use LogicException;
use Override;
use Throwable;

/**
 * A connection that fails when told to, and says the savepoints it sets and releases.
 */
final class RivalConnection extends Connection
{
    public ?Throwable $failure = null;

    /** Whether the rows come in the other order, as a server is free to give them. */
    public bool $reversed = false;

    /** @var list<string> */
    public array $set = [];

    /** @var list<string> */
    public array $released = [];

    public static function sqlite(): self
    {
        $connection = Database::sqlite(self::class);

        return $connection instanceof self ? $connection : throw new LogicException('The driver manager made another connection.');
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
        return $this->failure instanceof Throwable ? throw $this->failure : parent::insert($table, $data, $types);
    }

    #[Override]
    public function delete(string $table, array $criteria = [], array $types = []): int|string
    {
        return $this->failure instanceof Throwable ? throw $this->failure : parent::delete($table, $criteria, $types);
    }

    #[Override]
    public function fetchAllAssociative(string $query, array $params = [], array $types = []): array
    {
        $rows = parent::fetchAllAssociative($query, $params, $types);

        return $this->reversed ? array_reverse($rows) : $rows;
    }
}
