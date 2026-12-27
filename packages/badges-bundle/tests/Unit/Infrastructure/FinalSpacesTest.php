<?php

declare(strict_types=1);

namespace Tilttek\BadgesBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\BadgesTables;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\DbalAwardStore;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\DbalGrantStore;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\DbalProfileStore;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\DbalProgressStore;
use Tilttek\BadgesBundle\Infrastructure\Doctrine\Rows;

#[CoversClass(DbalAwardStore::class)]
#[CoversClass(DbalGrantStore::class)]
#[CoversClass(DbalProfileStore::class)]
#[CoversClass(DbalProgressStore::class)]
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

        foreach (BadgesTables::configure(Schema::editor()->create())->getTables() as $table) {
            foreach ($connection->getDatabasePlatform()->getCreateTableSQL($table) as $sql) {
                $connection->executeStatement((string) preg_replace('/VARCHAR\(\d+\)/', '$0 COLLATE RTRIM', $sql));
            }
        }

        return $connection;
    }
}
