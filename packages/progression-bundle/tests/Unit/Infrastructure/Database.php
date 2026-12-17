<?php

declare(strict_types=1);

namespace Tilttek\ProgressionBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Tilttek\ProgressionBundle\Infrastructure\Doctrine\ProgressionTables;

/**
 * A SQLite database with the progression's tables, in memory or in a file.
 */
final class Database
{
    private function __construct()
    {
    }

    public static function connection(): Connection
    {
        return self::create(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]));
    }

    /**
     * A SQLite database in a file, which several processes open at once: its journal written ahead, so that they read
     * while one writes.
     */
    public static function file(string $path): Connection
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => $path]);
        $connection->executeStatement('PRAGMA journal_mode = WAL');

        return self::create($connection);
    }

    private static function create(Connection $connection): Connection
    {
        foreach ($connection->getDatabasePlatform()->getCreateTablesSQL(ProgressionTables::configure(new Schema())->getTables()) as $sql) {
            $connection->executeStatement($sql);
        }

        return $connection;
    }
}
