<?php

declare(strict_types=1);

namespace Tilttek\QuestsBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalCatalog;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalCompletionStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalContributionStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalDuelStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalEnrolmentStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\DbalInvitationStore;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\QuestsTables;
use Tilttek\QuestsBundle\Infrastructure\Doctrine\Rows;

#[CoversClass(DbalCatalog::class)]
#[CoversClass(DbalCompletionStore::class)]
#[CoversClass(DbalContributionStore::class)]
#[CoversClass(DbalDuelStore::class)]
#[CoversClass(DbalEnrolmentStore::class)]
#[CoversClass(DbalInvitationStore::class)]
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

        foreach (QuestsTables::configure(Schema::editor()->create())->getTables() as $table) {
            foreach ($connection->getDatabasePlatform()->getCreateTableSQL($table) as $sql) {
                $connection->executeStatement((string) preg_replace('/VARCHAR\(\d+\)/', '$0 COLLATE RTRIM', $sql));
            }
        }

        return $connection;
    }
}
