<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\DbalFeedbackStore;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\DbalParticipationStore;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\DbalSignalStore;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\DbalTableStore;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\Places;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\Rows;
use Tilttek\TableSafetyBundle\Infrastructure\Doctrine\TableSafetyTables;

#[CoversClass(DbalFeedbackStore::class)]
#[CoversClass(DbalParticipationStore::class)]
#[CoversClass(DbalSignalStore::class)]
#[CoversClass(DbalTableStore::class)]
#[CoversClass(Places::class)]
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

        foreach (TableSafetyTables::configure(Schema::editor()->create())->getTables() as $table) {
            foreach ($connection->getDatabasePlatform()->getCreateTableSQL($table) as $sql) {
                $connection->executeStatement((string) preg_replace('/VARCHAR\(\d+\)/', '$0 COLLATE RTRIM', $sql));
            }
        }

        return $connection;
    }
}
