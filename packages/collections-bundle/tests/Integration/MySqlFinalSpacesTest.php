<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Tools\DsnParser;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\CollectionsTables;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalChoiceStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalCompletionStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalCopyStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalLootStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalOpeningStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\Rows;
use Tilttek\CollectionsBundle\Tests\Unit\Infrastructure\FinalSpacesTestCase;

#[CoversClass(DbalChoiceStore::class)]
#[CoversClass(DbalCompletionStore::class)]
#[CoversClass(DbalCopyStore::class)]
#[CoversClass(DbalLootStore::class)]
#[CoversClass(DbalOpeningStore::class)]
#[CoversClass(Rows::class)]
#[Group('mysql')]
final class MySqlFinalSpacesTest extends FinalSpacesTestCase
{
    #[Override]
    protected function connection(): Connection
    {
        $url = getenv('TILTTEK_COLLECTIONS_TEST_MYSQL_URL');

        if (!\is_string($url) || '' === $url) {
            $url = getenv('PHIL_TEST_MYSQL_URL');
        }

        if (!\is_string($url) || '' === $url) {
            self::markTestSkipped('No server: set TILTTEK_COLLECTIONS_TEST_MYSQL_URL or PHIL_TEST_MYSQL_URL.');
        }

        $connection = DriverManager::getConnection(new DsnParser(['mysql' => 'pdo_mysql'])->parse($url));
        $manager = $connection->createSchemaManager();

        foreach (CollectionsTables::configure(Schema::editor()->create(), $connection->getDatabasePlatform())->getTables() as $table) {
            $connection->executeStatement('DROP TABLE IF EXISTS '.$table->getObjectName()->getUnqualifiedName()->getValue());
            $manager->createTable($table);
        }

        return $connection;
    }
}
