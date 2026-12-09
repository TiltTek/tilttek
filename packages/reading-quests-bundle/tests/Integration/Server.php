<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use PHPUnit\Framework\TestCase;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\ReadingTables;

/**
 * A connection to the real server of the first variable set, the reading tables, the books' included, dropped and
 * created again once per process, then emptied before each test. Without a variable, the test is skipped.
 */
final class Server
{
    /**
     * The URLs whose tables this process created.
     *
     * @var array<string, true>
     */
    private static array $created = [];

    private function __construct()
    {
    }

    public static function connect(string ...$variables): Connection
    {
        foreach ($variables as $variable) {
            $url = getenv($variable);

            if (\is_string($url) && '' !== $url) {
                return self::emptied($url);
            }
        }

        TestCase::markTestSkipped(\sprintf('Set %s, or run phil-dev services, to test against a real server.', implode(' or ', $variables)));
    }

    private static function emptied(string $url): Connection
    {
        $connection = DriverManager::getConnection(new DsnParser(['mysql' => 'pdo_mysql', 'postgresql' => 'pdo_pgsql', 'postgres' => 'pdo_pgsql'])->parse($url));
        $tables = ReadingTables::tables($connection->getDatabasePlatform(), true);

        if (!isset(self::$created[$url])) {
            foreach (array_keys($tables) as $table) {
                $connection->executeStatement('DROP TABLE IF EXISTS '.$table);
            }

            foreach ($connection->getDatabasePlatform()->getCreateTablesSQL(array_values($tables)) as $sql) {
                $connection->executeStatement($sql);
            }

            self::$created[$url] = true;
        }

        foreach (array_keys($tables) as $table) {
            $connection->executeStatement('DELETE FROM '.$table);
        }

        return $connection;
    }
}
