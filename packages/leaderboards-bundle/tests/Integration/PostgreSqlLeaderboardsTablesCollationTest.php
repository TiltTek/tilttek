<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\LeaderboardsSchemaListener;
use Tilttek\LeaderboardsBundle\Infrastructure\Doctrine\LeaderboardsTables;

#[CoversClass(LeaderboardsTables::class)]
#[CoversClass(LeaderboardsSchemaListener::class)]
#[Group('postgresql')]
final class PostgreSqlLeaderboardsTablesCollationTest extends ServerLeaderboardsTablesCollationTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_LEADERBOARDS_TEST_POSTGRESQL_URL', 'PHIL_TEST_POSTGRESQL_URL'];
    }
}
