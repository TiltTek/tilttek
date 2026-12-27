<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Tools\DsnParser;
use Override;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\LeaderboardsTables;

/**
 * The tables of the bundle, created anew on the MySQL server of `phil-dev services`, or of the package's own variable.
 */
trait OnEmptyMySqlTables
{
    #[Override]
    protected function connection(): Connection
    {
        $url = getenv('TILTTEK_LEADERBOARDS_TEST_MYSQL_URL');

        if (!\is_string($url) || '' === $url) {
            $url = getenv('PHIL_TEST_MYSQL_URL');
        }

        if (!\is_string($url) || '' === $url) {
            self::markTestSkipped('No server: set TILTTEK_LEADERBOARDS_TEST_MYSQL_URL or PHIL_TEST_MYSQL_URL.');
        }

        $connection = DriverManager::getConnection(new DsnParser(['mysql' => 'pdo_mysql'])->parse($url));
        $manager = $connection->createSchemaManager();

        foreach (LeaderboardsTables::configure(Schema::editor()->create(), $connection->getDatabasePlatform())->getTables() as $table) {
            $connection->executeStatement('DROP TABLE IF EXISTS '.$table->getObjectName()->getUnqualifiedName()->getValue());
            $manager->createTable($table);
        }

        return $connection;
    }
}
