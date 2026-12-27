<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Tools\DsnParser;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\DbalFeedbackStore;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\DbalParticipationStore;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\DbalSignalStore;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\DbalTableStore;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\Places;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\Rows;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\TableSafetyTables;
use Tilttek\TableSafetyBundle\Tests\Unit\Infrastructure\FinalSpacesTestCase;

#[CoversClass(DbalFeedbackStore::class)]
#[CoversClass(DbalParticipationStore::class)]
#[CoversClass(DbalSignalStore::class)]
#[CoversClass(DbalTableStore::class)]
#[CoversClass(Places::class)]
#[CoversClass(Rows::class)]
#[Group('mysql')]
final class MySqlFinalSpacesTest extends FinalSpacesTestCase
{
    #[Override]
    protected function connection(): Connection
    {
        $url = getenv('TILTTEK_TABLE_SAFETY_TEST_MYSQL_URL');

        if (!\is_string($url) || '' === $url) {
            $url = getenv('PHIL_TEST_MYSQL_URL');
        }

        if (!\is_string($url) || '' === $url) {
            self::markTestSkipped('No server: set TILTTEK_TABLE_SAFETY_TEST_MYSQL_URL or PHIL_TEST_MYSQL_URL.');
        }

        $connection = DriverManager::getConnection(new DsnParser(['mysql' => 'pdo_mysql'])->parse($url));
        $manager = $connection->createSchemaManager();

        foreach (TableSafetyTables::configure(Schema::editor()->create(), $connection->getDatabasePlatform())->getTables() as $table) {
            $connection->executeStatement('DROP TABLE IF EXISTS '.$table->getObjectName()->getUnqualifiedName()->getValue());
            $manager->createTable($table);
        }

        return $connection;
    }
}
