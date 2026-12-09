<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use PHPUnit\Framework\TestCase;
use Tilttek\JournalBundle\Infrastructure\Doctrine\JournalTables;

/**
 * A connection to the real server of the first variable set, the journal's tables dropped and created again before
 * each test: the sequence of the entries starts at 1 again, as the tests expect. Without a variable, the test is
 * skipped.
 */
final class Server
{
    private function __construct()
    {
    }

    public static function connect(string ...$variables): Connection
    {
        foreach ($variables as $variable) {
            $url = getenv($variable);

            if (\is_string($url) && '' !== $url) {
                return self::fresh(DriverManager::getConnection(new DsnParser(['mysql' => 'pdo_mysql', 'postgresql' => 'pdo_pgsql', 'postgres' => 'pdo_pgsql'])->parse($url)));
            }
        }

        TestCase::markTestSkipped(\sprintf('Set %s, or run phil-dev services, to test against a real server.', implode(' or ', $variables)));
    }

    private static function fresh(Connection $connection): Connection
    {
        foreach ([JournalTables::BLOCKS, JournalTables::ENTRIES] as $table) {
            $connection->executeStatement('DROP TABLE IF EXISTS '.$table);
        }

        foreach ($connection->getDatabasePlatform()->getCreateTablesSQL(array_values(JournalTables::tables($connection->getDatabasePlatform()))) as $sql) {
            $connection->executeStatement($sql);
        }

        return $connection;
    }
}
