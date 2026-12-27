<?php

declare(strict_types=1);

namespace Tilttek\PointsBundle\Tests\Integration;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Tilttek\PointsBundle\Infrastructure\Doctrine\PointsSchemaListener;
use Tilttek\PointsBundle\Infrastructure\Doctrine\PointsTables;

#[CoversClass(PointsTables::class)]
#[CoversClass(PointsSchemaListener::class)]
#[Group('postgresql')]
final class PostgreSqlPointsTablesCollationTest extends ServerPointsTablesCollationTestCase
{
    #[Override]
    protected static function variables(): array
    {
        return ['TILTTEK_POINTS_TEST_POSTGRESQL_URL', 'PHIL_TEST_POSTGRESQL_URL'];
    }
}
