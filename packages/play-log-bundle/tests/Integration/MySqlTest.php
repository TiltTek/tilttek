<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLogBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\PlayLogBundle\Infrastructure\Doctrine\DbalPlayStore;
use Tilttek\PlayLogBundle\Infrastructure\Doctrine\ExactIdentifiersListener;
use Tilttek\PlayLogBundle\Infrastructure\Doctrine\Rows;

/**
 * The bundle on a real MySQL server, that of `phil-dev services` or of the package's own variable.
 */
#[CoversClass(Atomic::class)]
#[CoversClass(DbalPlayStore::class)]
#[CoversClass(ExactIdentifiersListener::class)]
#[CoversClass(Rows::class)]
#[Group('mysql')]
final class MySqlTest extends ServerTestCase
{
    public function testAWaitForALockIsAConflict(): void
    {
        $site = $this->site();
        $play = $site->play();
        $other = $this->other();
        $rival = $this->rival();
        $rival->beginTransaction();

        $other->log->confirm('one', 'bob');
        $this->connection()->executeStatement('SET innodb_lock_wait_timeout = 1');

        self::assertConflict(static fn (): Play => $site->store->save($play));
        $rival->commit();
        self::assertSame(2, $site->log->play('one')->version);
    }

    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_PLAY_LOG_TEST_MYSQL_URL', 'PHIL_TEST_MYSQL_URL'];
    }

    #[Override]
    protected static function deadlock(Connection $connection): void
    {
        $connection->executeStatement("SIGNAL SQLSTATE '40001' SET MYSQL_ERRNO = 1213, MESSAGE_TEXT = 'Deadlock found when trying to get lock'");
    }
}
