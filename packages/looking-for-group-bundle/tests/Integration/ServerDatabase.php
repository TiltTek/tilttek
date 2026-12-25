<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Tools\DsnParser;
use Phil\MatchmakingBundle\Infrastructure\Doctrine\MatchmakingTables;
use Tilttek\LookingForGroupBundle\Infrastructure\Doctrine\LookingForGroupTables;

/**
 * The tables of the two bundles on a real server, dropped and created again before each test.
 */
final class ServerDatabase
{
    private function __construct()
    {
    }

    /**
     * The URL of the first variable set and not empty, or null.
     */
    public static function url(string ...$variables): ?string
    {
        foreach ($variables as $variable) {
            $url = getenv($variable);

            if (\is_string($url) && '' !== $url) {
                return $url;
            }
        }

        return null;
    }

    public static function connect(string $url): Connection
    {
        $connection = self::open($url);
        $platform = $connection->getDatabasePlatform();
        $schema = self::schema($connection);

        foreach ($schema->getTables() as $table) {
            /** @var non-empty-string&literal-string $name the name of a table of the two bundles */
            $name = $table->getObjectName()->toSQL($platform);
            $connection->executeStatement('DROP TABLE IF EXISTS '.$name);
        }

        foreach ($schema->toSql($platform) as $sql) {
            /** @var literal-string $sql the DDL DBAL generates from the schema */
            $connection->executeStatement($sql);
        }

        return $connection;
    }

    /**
     * Another connection to the server, as another request would open.
     */
    public static function open(string $url): Connection
    {
        return DriverManager::getConnection(new DsnParser(['mysql' => 'pdo_mysql', 'mariadb' => 'pdo_mysql', 'postgresql' => 'pdo_pgsql', 'postgres' => 'pdo_pgsql'])->parse($url));
    }

    public static function schema(Connection $connection): Schema
    {
        $platform = $connection->getDatabasePlatform();

        return LookingForGroupTables::configure(MatchmakingTables::configure(Schema::editor()->create(), platform: $platform), platform: $platform);
    }
}
