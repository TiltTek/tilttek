<?php

declare(strict_types=1);

namespace Tilttek\LuckTokensBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\LuckTokensBundle\Infrastructure\Doctrine\DbalTokenLedger;
use Tilttek\LuckTokensBundle\Infrastructure\Doctrine\DbalTokenRules;
use Tilttek\LuckTokensBundle\Infrastructure\Doctrine\LuckTokensTables;
use Tilttek\LuckTokensBundle\Infrastructure\Doctrine\Rows;

#[CoversClass(DbalTokenLedger::class)]
#[CoversClass(DbalTokenRules::class)]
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

        foreach (LuckTokensTables::tables($connection->getDatabasePlatform()) as $table) {
            foreach ($connection->getDatabasePlatform()->getCreateTableSQL($table) as $sql) {
                $connection->executeStatement((string) preg_replace('/VARCHAR\(\d+\)/', '$0 COLLATE RTRIM', $sql));
            }
        }

        return $connection;
    }
}
