<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Tests\Unit\Fixture;

use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\DriverManager;
use Tilttek\JournalBundle\Infrastructure\Doctrine\JournalTables;

/**
 * A SQLite database in memory with the journal's tables, through the middlewares a test gives.
 */
final class Database
{
    private function __construct()
    {
    }

    public static function connection(Middleware ...$middlewares): Connection
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], new Configuration()->setMiddlewares($middlewares));

        foreach ($connection->getDatabasePlatform()->getCreateTablesSQL(array_values(JournalTables::tables($connection->getDatabasePlatform()))) as $sql) {
            $connection->executeStatement($sql);
        }

        return $connection;
    }
}
