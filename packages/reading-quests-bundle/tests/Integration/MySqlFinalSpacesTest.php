<?php

declare(strict_types=1);

namespace Tilttek\ReadingQuestsBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalBookShelf;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalGoalRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\DbalReadingRepository;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\ReadingTables;
use Tilttek\ReadingQuestsBundle\Infrastructure\Doctrine\Rows;
use Tilttek\ReadingQuestsBundle\Tests\Unit\Infrastructure\FinalSpacesTestCase;

#[CoversClass(DbalBookShelf::class)]
#[CoversClass(DbalGoalRepository::class)]
#[CoversClass(DbalReadingRepository::class)]
#[CoversClass(Rows::class)]
#[Group('mysql')]
final class MySqlFinalSpacesTest extends FinalSpacesTestCase
{
    #[Override]
    protected function connection(): Connection
    {
        $url = getenv('TILTTEK_READING_QUESTS_TEST_MYSQL_URL');

        if (!\is_string($url) || '' === $url) {
            $url = getenv('PHIL_TEST_MYSQL_URL');
        }

        if (!\is_string($url) || '' === $url) {
            self::markTestSkipped('No server: set TILTTEK_READING_QUESTS_TEST_MYSQL_URL or PHIL_TEST_MYSQL_URL.');
        }

        $connection = DriverManager::getConnection(new DsnParser(['mysql' => 'pdo_mysql'])->parse($url));
        $manager = $connection->createSchemaManager();

        foreach (ReadingTables::tables($connection->getDatabasePlatform(), true) as $table) {
            $connection->executeStatement('DROP TABLE IF EXISTS '.$table->getObjectName()->getUnqualifiedName()->getValue());
            $manager->createTable($table);
        }

        return $connection;
    }
}
