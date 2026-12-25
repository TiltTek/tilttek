<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture;

use Closure;
use Doctrine\DBAL\Connection;
use LogicException;
use Override;

/**
 * A connection where another request writes just after the first update that finds no row, and which says the savepoints
 * it sets and releases.
 */
final class RivalConnection extends Connection
{
    /** @var ?Closure(): mixed */
    public ?Closure $rival = null;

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
    public function update(string $table, array $data, array $criteria = [], array $types = []): int|string
    {
        $updated = parent::update($table, $data, $criteria, $types);

        if (0 === $updated && $this->rival instanceof Closure) {
            $rival = $this->rival;
            $this->rival = null;
            $rival();
        }

        return $updated;
    }
}
