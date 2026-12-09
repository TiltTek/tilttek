<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\JournalBundle\Infrastructure\Doctrine\DbalJournalStore;
use Tilttek\JournalBundle\Infrastructure\Doctrine\JournalTables;
use Tilttek\JournalBundle\Infrastructure\Doctrine\Rows;
use Tilttek\JournalBundle\Tests\Unit\Infrastructure\JournalStoreTestCase;

/**
 * The store on a real PostgreSQL server, read from `TILTTEK_JOURNAL_TEST_POSTGRESQL_URL`, else from
 * `PHIL_TEST_POSTGRESQL_URL`, which `phil-dev services env` sets.
 */
#[CoversClass(DbalJournalStore::class)]
#[CoversClass(JournalTables::class)]
#[CoversClass(Rows::class)]
#[Group('postgresql')]
final class PostgreSqlJournalStoreTest extends JournalStoreTestCase
{
    #[Override]
    protected function connection(): Connection
    {
        return Server::connect('TILTTEK_JOURNAL_TEST_POSTGRESQL_URL', 'PHIL_TEST_POSTGRESQL_URL');
    }
}
