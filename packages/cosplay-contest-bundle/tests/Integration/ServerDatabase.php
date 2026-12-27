<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Integration;

use Closure;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use LogicException;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\Database;
use Tilttek\CosplayContestBundle\Tests\Unit\Fixture\RivalConnection;

/**
 * The tables of the bundle on a real server, dropped and created again before each test.
 *
 * @phpstan-import-type Params from DriverManager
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
        return DriverManager::getConnection(self::parameters($url));
    }

    /**
     * @return Params
     */
    private static function parameters(string $url): array
    {
        return new DsnParser(['mysql' => 'pdo_mysql', 'mariadb' => 'pdo_mysql', 'postgresql' => 'pdo_pgsql', 'postgres' => 'pdo_pgsql'])->parse($url);
    }

    /**
     * A connection that says each statement it is about to read.
     *
     * @param Closure(string): void $reads
     */
    public static function rival(string $url, Closure $reads): RivalConnection
    {
        $connection = DriverManager::getConnection(['wrapperClass' => RivalConnection::class] + self::parameters($url));

        if (!$connection instanceof RivalConnection) {
            throw new LogicException('The driver manager made another connection.');
        }

        $connection->reads = $reads;

        return $connection;
    }
}
