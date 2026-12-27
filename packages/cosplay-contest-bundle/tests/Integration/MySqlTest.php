<?php

declare(strict_types=1);

namespace Tilttek\CosplayContestBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\CosplayContestBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\CosplayContestBundle\Infrastructure\Doctrine\DbalShowStore;
use Tilttek\CosplayContestBundle\Infrastructure\Doctrine\ExactIdentifiersListener;
use Tilttek\CosplayContestBundle\Infrastructure\Doctrine\Rows;

/**
 * The bundle on a real MySQL server, that of `phil-dev services` or of the package's own variable.
 */
#[CoversClass(Atomic::class)]
#[CoversClass(DbalShowStore::class)]
#[CoversClass(ExactIdentifiersListener::class)]
#[CoversClass(Rows::class)]
#[Group('mysql')]
final class MySqlTest extends ServerTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_COSPLAY_CONTEST_TEST_MYSQL_URL', 'PHIL_TEST_MYSQL_URL'];
    }

    #[Override]
    protected static function deadlock(Connection $connection): void
    {
        $connection->executeStatement("SIGNAL SQLSTATE '40001' SET MYSQL_ERRNO = 1213, MESSAGE_TEXT = 'Deadlock found when trying to get lock'");
    }
}
