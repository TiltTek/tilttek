<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Tools\DsnParser;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\EscapeRoomBundle\Infrastructure\Doctrine\DbalGameStore;
use Tilttek\EscapeRoomBundle\Infrastructure\Doctrine\DbalResultStore;
use Tilttek\EscapeRoomBundle\Infrastructure\Doctrine\DbalScreenStore;
use Tilttek\EscapeRoomBundle\Infrastructure\Doctrine\DbalSeatLedger;
use Tilttek\EscapeRoomBundle\Infrastructure\Doctrine\EscapeRoomTables;
use Tilttek\EscapeRoomBundle\Infrastructure\Doctrine\Rows;
use Tilttek\EscapeRoomBundle\Tests\Unit\Infrastructure\FinalSpacesTestCase;

#[CoversClass(DbalGameStore::class)]
#[CoversClass(DbalResultStore::class)]
#[CoversClass(DbalScreenStore::class)]
#[CoversClass(DbalSeatLedger::class)]
#[CoversClass(Rows::class)]
#[Group('mysql')]
final class MySqlFinalSpacesTest extends FinalSpacesTestCase
{
    #[Override]
    protected function connection(): Connection
    {
        $url = getenv('TILTTEK_ESCAPE_ROOM_TEST_MYSQL_URL');

        if (!\is_string($url) || '' === $url) {
            $url = getenv('PHIL_TEST_MYSQL_URL');
        }

        if (!\is_string($url) || '' === $url) {
            self::markTestSkipped('No server: set TILTTEK_ESCAPE_ROOM_TEST_MYSQL_URL or PHIL_TEST_MYSQL_URL.');
        }

        $connection = DriverManager::getConnection(new DsnParser(['mysql' => 'pdo_mysql'])->parse($url));
        $manager = $connection->createSchemaManager();

        foreach (EscapeRoomTables::configure(Schema::editor()->create(), $connection->getDatabasePlatform())->getTables() as $table) {
            $connection->executeStatement('DROP TABLE IF EXISTS '.$table->getObjectName()->getUnqualifiedName()->getValue());
            $manager->createTable($table);
        }

        return $connection;
    }
}
