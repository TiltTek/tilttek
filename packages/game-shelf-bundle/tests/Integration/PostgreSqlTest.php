<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Tests\Integration;

use Doctrine\DBAL\Connection;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\GameShelfBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\GameShelfBundle\Infrastructure\Doctrine\DbalShelfStore;
use Tilttek\GameShelfBundle\Infrastructure\Doctrine\ExactIdentifiersListener;
use Tilttek\GameShelfBundle\Infrastructure\Doctrine\Rows;

/**
 * The bundle on a real PostgreSQL server, that of `phil-dev services` or of the package's own variable.
 */
#[CoversClass(Atomic::class)]
#[CoversClass(DbalShelfStore::class)]
#[CoversClass(ExactIdentifiersListener::class)]
#[CoversClass(Rows::class)]
#[Group('postgresql')]
final class PostgreSqlTest extends ServerTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_GAME_SHELF_TEST_POSTGRESQL_URL', 'PHIL_TEST_POSTGRESQL_URL'];
    }

    #[Override]
    protected static function deadlock(Connection $connection): void
    {
        $connection->executeStatement("DO \$\$ BEGIN RAISE EXCEPTION 'deadlock detected' USING ERRCODE = '40P01'; END \$\$");
    }
}
