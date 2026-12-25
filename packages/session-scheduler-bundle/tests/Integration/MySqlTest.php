<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\SessionScheduler\Exception\ScheduleConflict;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalFeedStore;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalReminderLedger;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalSessionStore;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\DbalUnitOfWork;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\ExactIdentifiersListener;
use Tilttek\SessionSchedulerBundle\Infrastructure\Doctrine\Rows;

/**
 * The bundle on a real MySQL server, that of `phil-dev services` or of the package's own variable.
 */
#[CoversClass(Atomic::class)]
#[CoversClass(DbalFeedStore::class)]
#[CoversClass(DbalReminderLedger::class)]
#[CoversClass(DbalSessionStore::class)]
#[CoversClass(DbalUnitOfWork::class)]
#[CoversClass(ExactIdentifiersListener::class)]
#[CoversClass(Rows::class)]
#[Group('mysql')]
final class MySqlTest extends ServerTestCase
{
    public function testAWaitForALockIsAConflict(): void
    {
        $site = $this->site();
        $site->series();
        [$session] = $site->plan();
        $other = $this->other();
        $other->connection->beginTransaction();
        $other->scheduler->confirm($session->id, 'bob');
        $this->connection()->executeStatement('SET innodb_lock_wait_timeout = 1');

        try {
            new DbalUnitOfWork($this->connection())->run(static fn (): mixed => $site->scheduler->confirm($session->id, 'ada'));
            self::fail('The other request holds the session.');
        } catch (ScheduleConflict) {
            $other->connection->commit();
        }

        $site->scheduler->confirm($session->id, 'ada');
        self::assertCount(2, $site->scheduler->session($session->id)->replies);
    }

    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_SESSION_SCHEDULER_TEST_MYSQL_URL', 'PHIL_TEST_MYSQL_URL'];
    }

    #[Override]
    protected static function deadlock(Connection $connection): void
    {
        $connection->executeStatement("SIGNAL SQLSTATE '40001' SET MYSQL_ERRNO = 1213, MESSAGE_TEXT = 'Deadlock found when trying to get lock'");
    }
}
