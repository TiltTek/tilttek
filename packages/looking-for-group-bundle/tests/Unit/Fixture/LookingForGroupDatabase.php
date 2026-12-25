<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Unit\Fixture;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use LogicException;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\LookingForGroupTables;

/**
 * An SQLite database in memory holding the two tables under a prefix, beside the tables of the schema given.
 */
final class LookingForGroupDatabase
{
    private function __construct()
    {
    }

    public static function connect(string $prefix = LookingForGroupTables::DEFAULT_PREFIX, ?Schema $beside = null): InsertCountingConnection
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true, 'wrapperClass' => InsertCountingConnection::class]);

        if (!$connection instanceof InsertCountingConnection) {
            throw new LogicException('The connection is not the counting one.');
        }

        foreach (LookingForGroupTables::configure($beside ?? Schema::editor()->create(), $prefix)->toSql($connection->getDatabasePlatform()) as $sql) {
            /** @var literal-string $sql the DDL DBAL generates from the schema, no value of a test in it */
            $connection->executeStatement($sql);
        }

        return $connection;
    }
}
