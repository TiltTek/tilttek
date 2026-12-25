<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use Tilttek\SessionSchedulerBundle\Tests\Unit\Fixture\Database;

/**
 * The tables of the bundle on a real server, dropped and created again before each test.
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
        Database::create($connection);

        return $connection;
    }

    /**
     * Another connection to the server, as another request would open.
     */
    public static function open(string $url): Connection
    {
        return DriverManager::getConnection(new DsnParser(['mysql' => 'pdo_mysql', 'mariadb' => 'pdo_mysql', 'postgresql' => 'pdo_pgsql', 'postgres' => 'pdo_pgsql'])->parse($url));
    }
}
