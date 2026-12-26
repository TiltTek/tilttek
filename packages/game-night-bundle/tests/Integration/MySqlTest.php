<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNightBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\GameNightBundle\Infrastructure\Doctrine\DbalNightStore;
use Tilttek\GameNightBundle\Infrastructure\Doctrine\ExactIdentifiersListener;
use Tilttek\GameNightBundle\Infrastructure\Doctrine\Rows;

/**
 * The bundle on a real MySQL server, that of `phil-dev services` or of the package's own variable.
 */
#[CoversClass(Atomic::class)]
#[CoversClass(DbalNightStore::class)]
#[CoversClass(ExactIdentifiersListener::class)]
#[CoversClass(Rows::class)]
#[Group('mysql')]
final class MySqlTest extends ServerTestCase
{
    public function testAWaitForALockIsAConflict(): void
    {
        $site = $this->site();
        $night = $site->night();
        $other = $this->other();
        $rival = $this->rival();
        $rival->beginTransaction();

        $other->nights->register('one', 'ada');
        $this->connection()->executeStatement('SET innodb_lock_wait_timeout = 1');

        self::assertConflict(static fn (): GameNight => $site->rows->save($night->registered('bob')));
        $rival->commit();
        self::assertSame(['+ada'], $site->members());
    }

    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_GAME_NIGHT_TEST_MYSQL_URL', 'PHIL_TEST_MYSQL_URL'];
    }

    #[Override]
    protected static function deadlock(Connection $connection): void
    {
        $connection->executeStatement("SIGNAL SQLSTATE '40001' SET MYSQL_ERRNO = 1213, MESSAGE_TEXT = 'Deadlock found when trying to get lock'");
    }
}
