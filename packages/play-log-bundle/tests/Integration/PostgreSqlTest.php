<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\PlayLogBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\PlayLogBundle\Infrastructure\Doctrine\DbalPlayStore;
use Tilttek\PlayLogBundle\Infrastructure\Doctrine\ExactIdentifiersListener;
use Tilttek\PlayLogBundle\Infrastructure\Doctrine\Rows;

/**
 * The bundle on a real PostgreSQL server, that of `phil-dev services` or of the package's own variable.
 */
#[CoversClass(Atomic::class)]
#[CoversClass(DbalPlayStore::class)]
#[CoversClass(ExactIdentifiersListener::class)]
#[CoversClass(Rows::class)]
#[Group('postgresql')]
final class PostgreSqlTest extends ServerTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_PLAY_LOG_TEST_POSTGRESQL_URL', 'PHIL_TEST_POSTGRESQL_URL'];
    }

    #[Override]
    protected static function deadlock(Connection $connection): void
    {
        $connection->executeStatement("DO \$\$ BEGIN RAISE EXCEPTION 'deadlock detected' USING ERRCODE = '40P01'; END \$\$");
    }
}
