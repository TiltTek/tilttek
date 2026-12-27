<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\Shelf;
use Tilttek\GameShelfBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\GameShelfBundle\Infrastructure\Doctrine\DbalShelfStore;
use Tilttek\GameShelfBundle\Infrastructure\Doctrine\ExactIdentifiersListener;
use Tilttek\GameShelfBundle\Infrastructure\Doctrine\Rows;

/**
 * The bundle on a real MySQL server, that of `phil-dev services` or of the package's own variable.
 */
#[CoversClass(Atomic::class)]
#[CoversClass(DbalShelfStore::class)]
#[CoversClass(ExactIdentifiersListener::class)]
#[CoversClass(Rows::class)]
#[Group('mysql')]
final class MySqlTest extends ServerTestCase
{
    public function testAWaitForALockIsAConflict(): void
    {
        $site = $this->site();
        $shelf = $site->shelves->place('ada', new Copy('box-1', 'azul'));
        $other = $this->other();
        $rival = $this->rival();
        $rival->beginTransaction();

        $other->shelves->place('ada', new Copy('box-2', 'chess'));
        $this->connection()->executeStatement('SET innodb_lock_wait_timeout = 1');

        self::assertConflict(static fn (): Shelf => $site->rows->save($shelf->withoutCopy('box-1')));

        $rival->commit();
        self::assertCount(2, $site->rows->shelf('ada')->copies());
    }

    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_GAME_SHELF_TEST_MYSQL_URL', 'PHIL_TEST_MYSQL_URL'];
    }

    #[Override]
    protected static function deadlock(Connection $connection): void
    {
        $connection->executeStatement("SIGNAL SQLSTATE '40001' SET MYSQL_ERRNO = 1213, MESSAGE_TEXT = 'Deadlock found when trying to get lock'");
    }
}
