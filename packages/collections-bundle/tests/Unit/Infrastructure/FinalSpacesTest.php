<?php

declare(strict_types=1);

namespace Tilttek\CollectionsBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\CollectionsTables;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalChoiceStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalCompletionStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalCopyStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalLootStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\DbalOpeningStore;
use Tilttek\CollectionsBundle\Infrastructure\Doctrine\Rows;

#[CoversClass(DbalChoiceStore::class)]
#[CoversClass(DbalCompletionStore::class)]
#[CoversClass(DbalCopyStore::class)]
#[CoversClass(DbalLootStore::class)]
#[CoversClass(DbalOpeningStore::class)]
#[CoversClass(Rows::class)]
final class FinalSpacesTest extends FinalSpacesTestCase
{
    /**
     * SQLite's `RTRIM` collation ignores the spaces that end a text, as MySQL's `utf8mb4_bin` does.
     */
    #[Override]
    protected function connection(): Connection
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        foreach (CollectionsTables::configure(Schema::editor()->create())->getTables() as $table) {
            foreach ($connection->getDatabasePlatform()->getCreateTableSQL($table) as $sql) {
                $connection->executeStatement((string) preg_replace('/VARCHAR\(\d+\)/', '$0 COLLATE RTRIM', $sql));
            }
        }

        return $connection;
    }
}
