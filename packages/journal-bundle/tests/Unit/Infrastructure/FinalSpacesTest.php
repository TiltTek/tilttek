<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\JournalBundle\Infrastructure\Doctrine\DbalJournalStore;
use Tilttek\JournalBundle\Infrastructure\Doctrine\JournalTables;

#[CoversClass(DbalJournalStore::class)]
final class FinalSpacesTest extends FinalSpacesTestCase
{
    /**
     * SQLite's `RTRIM` collation ignores the spaces that end a text, as MySQL's `utf8mb4_bin` does.
     */
    #[Override]
    protected function connection(): Connection
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);

        foreach (JournalTables::tables($connection->getDatabasePlatform()) as $table) {
            foreach ($connection->getDatabasePlatform()->getCreateTableSQL($table) as $sql) {
                $connection->executeStatement((string) preg_replace('/VARCHAR\(\d+\)/', '$0 COLLATE RTRIM', $sql));
            }
        }

        return $connection;
    }
}
