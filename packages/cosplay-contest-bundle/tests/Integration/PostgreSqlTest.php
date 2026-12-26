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
 * The bundle on a real PostgreSQL server, that of `phil-dev services` or of the package's own variable.
 */
#[CoversClass(Atomic::class)]
#[CoversClass(DbalShowStore::class)]
#[CoversClass(ExactIdentifiersListener::class)]
#[CoversClass(Rows::class)]
#[Group('postgresql')]
final class PostgreSqlTest extends ServerTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_COSPLAY_CONTEST_TEST_POSTGRESQL_URL', 'PHIL_TEST_POSTGRESQL_URL'];
    }

    #[Override]
    protected static function deadlock(Connection $connection): void
    {
        $connection->executeStatement("DO \$\$ BEGIN RAISE EXCEPTION 'deadlock detected' USING ERRCODE = '40P01'; END \$\$");
    }
}
