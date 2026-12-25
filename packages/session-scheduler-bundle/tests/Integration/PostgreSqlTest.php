<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalFeedStore;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalReminderLedger;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalSessionStore;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalUnitOfWork;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\ExactIdentifiersListener;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\Rows;

/**
 * The bundle on a real PostgreSQL server, that of `phil-dev services` or of the package's own variable.
 */
#[CoversClass(Atomic::class)]
#[CoversClass(DbalFeedStore::class)]
#[CoversClass(DbalReminderLedger::class)]
#[CoversClass(DbalSessionStore::class)]
#[CoversClass(DbalUnitOfWork::class)]
#[CoversClass(ExactIdentifiersListener::class)]
#[CoversClass(Rows::class)]
#[Group('postgresql')]
final class PostgreSqlTest extends ServerTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_SESSION_SCHEDULER_TEST_POSTGRESQL_URL', 'PHIL_TEST_POSTGRESQL_URL'];
    }

    #[Override]
    protected static function deadlock(Connection $connection): void
    {
        $connection->executeStatement("DO \$\$ BEGIN RAISE EXCEPTION 'deadlock detected' USING ERRCODE = '40P01'; END \$\$");
    }
}
